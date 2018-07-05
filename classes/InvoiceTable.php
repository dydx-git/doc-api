<?php

class Invoice
{
    private $pdo;
    private $table;
    private $primaryKey;

    public function __construct(PDO $pdo, string $table, string $primaryKey)
    {
        $this->pdo = $pdo;
        $this->table = $table;
        $this->primaryKey = $primaryKey;
    }

    private function query($sql, $parameters = [])
    {
        $query = $this->pdo->prepare($sql);
        $query->execute($parameters);
        return $query;
    }

    public function getInvoice($clientid, $now)
    {
        $query = 'SELECT `' . $this->primaryKey . '` FROM `' . $this->table . '` WHERE clientid = ' . $clientid;
        $query .= ' AND MONTH(`date`) = ' . date('n', strtotime($now)) . ' AND YEAR(`date`) = ' . date('Y', strtotime($now));
        $query .= ' ORDER BY `' . $this->primaryKey . '`';
        $result = $this->query($query);
        return $result->fetchColumn();
    }

    public function insert($fields)
    {
        $query = 'INSERT INTO `' . $this->table . '` (';

        foreach ($fields as $key => $value) {
            $query .= '`' . $key . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ') VALUES (';

        foreach ($fields as $key => $value) {
            $query .= ':' . $key . ',';
        }
        $query = rtrim($query, ',');
        $query .= ')';
        $fields = $this->processDates($fields);
        $this->query($query, $fields);
        return $this->pdo->lastInsertId();
    }

    public function update($fields)
    {
        $query = ' UPDATE `' . $this->table . '` SET ';

        foreach ($fields as $key => $value) {
            $query .= '`' . $key . '` = :' . $key . ',';
        }
        $query = rtrim($query, ',');
        $query .= ' WHERE `' . $this->primaryKey . '` = :primaryKey';

        //Set the :primaryKey variable
        $fields['primaryKey'] = $fields['id'];
        $fields = $this->processDates($fields);

        $this->query($query, $fields);
        //header('location: index.php');
    }

    private function processDates($fields)
    {
        foreach ($fields as $key => $value) {
            if ($value instanceof DateTime) {
                $fields[$key] = $value->format('Y-m-d');
            }
        }

        return $fields;
    }

    // public function money_format($format, $number)
    // {
    //     $regex = '/%((?:[\^!\-]|\+|\(|\=.)*)([0-9]+)?' .
    //         '(?:#([0-9]+))?(?:\.([0-9]+))?([in%])/';
    //     setlocale(LC_MONETARY, 'en_US');
    //     $locale = localeconv();
    //     preg_match_all($regex, $format, $matches, PREG_SET_ORDER);
    //     foreach ($matches as $fmatch) {
    //         $value = floatval($number);
    //         $flags = array(
    //             'fillchar' => preg_match('/\=(.)/', $fmatch[1], $match) ?
    //             $match[1] : ' ',
    //             'nogroup' => preg_match('/\^/', $fmatch[1]) > 0,
    //             'usesignal' => preg_match('/\+|\(/', $fmatch[1], $match) ?
    //             $match[0] : '+',
    //             'nosimbol' => preg_match('/\!/', $fmatch[1]) > 0,
    //             'isleft' => preg_match('/\-/', $fmatch[1]) > 0,
    //         );
    //         $width = trim($fmatch[2]) ? (int) $fmatch[2] : 0;
    //         $left = trim($fmatch[3]) ? (int) $fmatch[3] : 0;
    //         $right = trim($fmatch[4]) ? (int) $fmatch[4] : $locale['int_frac_digits'];
    //         $conversion = $fmatch[5];

    //         $positive = true;
    //         if ($value < 0) {
    //             $positive = false;
    //             $value *= -1;
    //         }
    //         $letter = $positive ? 'p' : 'n';

    //         $prefix = $suffix = $cprefix = $csuffix = $signal = '';

    //         $signal = $positive ? $locale['positive_sign'] : $locale['negative_sign'];
    //         switch (true) {
    //             case $locale["{$letter}_sign_posn"] == 1 && $flags['usesignal'] == '+':
    //                 $prefix = $signal;
    //                 break;
    //             case $locale["{$letter}_sign_posn"] == 2 && $flags['usesignal'] == '+':
    //                 $suffix = $signal;
    //                 break;
    //             case $locale["{$letter}_sign_posn"] == 3 && $flags['usesignal'] == '+':
    //                 $cprefix = $signal;
    //                 break;
    //             case $locale["{$letter}_sign_posn"] == 4 && $flags['usesignal'] == '+':
    //                 $csuffix = $signal;
    //                 break;
    //             case $flags['usesignal'] == '(':
    //             case $locale["{$letter}_sign_posn"] == 0:
    //                 $prefix = '(';
    //                 $suffix = ')';
    //                 break;
    //         }
    //         if (!$flags['nosimbol']) {
    //             $currency = $cprefix .
    //                 ($conversion == 'i' ? $locale['int_curr_symbol'] : $locale['currency_symbol']) .
    //                 $csuffix;
    //         } else {
    //             $currency = '';
    //         }
    //         $space = $locale["{$letter}_sep_by_space"] ? ' ' : '';

    //         $value = number_format($value, $right, $locale['mon_decimal_point'],
    //             $flags['nogroup'] ? '' : $locale['mon_thousands_sep']);
    //         $value = @explode($locale['mon_decimal_point'], $value);

    //         $n = strlen($prefix) + strlen($currency) + strlen($value[0]);
    //         if ($left > 0 && $left > $n) {
    //             $value[0] = str_repeat($flags['fillchar'], $left - $n) . $value[0];
    //         }
    //         $value = implode($locale['mon_decimal_point'], $value);
    //         if ($locale["{$letter}_cs_precedes"]) {
    //             $value = $prefix . $currency . $space . $value . $suffix;
    //         } else {
    //             $value = $prefix . $value . $space . $currency . $suffix;
    //         }
    //         if ($width > 0) {
    //             $value = str_pad($value, $width, $flags['fillchar'], $flags['isleft'] ?
    //                 STR_PAD_RIGHT : STR_PAD_LEFT);
    //         }

    //         $format = str_replace($fmatch[0], $value, $format);
    //     }
    //     return $format;
    // }

    public function findAll($fields, $now)
    {
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table;
        $query .= ' WHERE MONTH(`date`) = ' . date('n', strtotime($now)) . ' AND YEAR(`date`) = ' . date('Y', strtotime($now));
        $query .= ' ORDER BY ' . $this->primaryKey . ' DESC';

        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findPending($fields){

        $now = new DateTime();
        $now = $now->format('Y-m-d');
        $query = 'SELECT ';
        foreach ($fields as $field) {
            $query .= '`' . $field . '`,';
        }
        $query = rtrim($query, ',');
        $query .= ' FROM ' . $this->table;
        $query .= ' WHERE `status` = 0 AND MONTH(`date`) != ' . date('n', strtotime($now));
        $query .= ' ORDER BY ' . $this->primaryKey . ' DESC';

        $result = $this->query($query);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }

    public function status($id)
    {
        $parameters = [':id' => $id];
        $query = 'UPDATE `invoice` SET `status` = 
            CASE 
                WHEN `status` = 0 THEN 1 
                WHEN `status` = 1 THEN -1 
                WHEN `status` = 1 THEN 0 
            END 
            WHERE `id` = :id';
        $this->query($query, $parameters);
    }
}
