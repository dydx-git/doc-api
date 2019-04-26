<?php

class DatabaseTable {
	protected $pdo;
	protected $table;
	protected $primaryKey;

	public function __construct(PDO $pdo, string $table, string $primaryKey) {
		$this->pdo = $pdo;
		$this->table = $table;
		$this->primaryKey = $primaryKey;
	}

	protected function query($sql, $parameters = []) {
		$query = $this->pdo->prepare($sql);
		$query->execute($parameters);
		return $query;
	}

	protected function processDates($fields) {
		foreach ($fields as $key => $value) {
			if ($value instanceof DateTime) {
				$fields[$key] = $value->format('Y-m-d H:i:s');
			}
		}

		return $fields;
	}

	protected function where($query, $whereOption) {
		$conditionalWord = (strpos($query, 'WHERE')) ? ' AND ' : ' WHERE ';

		if (!is_array($whereOption)) {
			$query .= $conditionalWord . 'MONTH(`date`) = ' . $whereOption->format('n') .
			' AND YEAR(`date`) = ' . $whereOption->format('Y');
		} else {
			$query .= $conditionalWord . "`date` BETWEEN '" . $whereOption[0]->format('Y-m-d') .
			"' AND date_add('" . $whereOption[1]->format('Y-m-d') . "', INTERVAL 1 DAY)";
		}

		return $query;
	}

	protected function order($query, $sortOption) {
		$query .= ' ORDER BY `' . $sortOption[0] . '` ';
		$query .=  (empty($sortOption[1])) ? ' ASC' : $sortOption[1];

		return $query;
	}

	public function insert($fields) {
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

	public function update($fields) {
		$query = ' UPDATE `' . $this->table . '` SET ';

		foreach ($fields as $key => $value) {
			$query .= '`' . $key . '` = :' . $key . ',';
		}

		$query = rtrim($query, ',');
		$query .= ' WHERE `' . $this->primaryKey . '` = :primaryKey';
		$fields['primaryKey'] = $fields['id'];
		$fields = $this->processDates($fields);

		$this->query($query, $fields);
	}

	public function delete($id) {
		$parameters = [':id' => $id];
		$this->query('DELETE FROM `' . $this->table . '` WHERE `' .
			$this->primaryKey . '` = :id', $parameters);
	}

	public function read($fields, $whereOption = null, $sortOption = null) {
		$query = 'SELECT ';

		foreach ($fields as $field) {
			$query .= '`' . $field . '`,';
		}

		$query = rtrim($query, ',');
		$query .= ' FROM ' . $this->table;

		$query = (!is_null($whereOption)) ? $this->where($query, $whereOption) : $query;

		$query = (!is_null($sortOption)) ? $this->order($query, $sortOption) : $query;

		$result = $this->query($query);

		return $result->fetchAll(PDO::FETCH_ASSOC);
	}

	public function find_by_id($fields, $value, $searchBy = null, $whereOption = null, $sortOption = null) {
		$query = 'SELECT ';
		foreach ($fields as $field) {
			$query .= '`' . $field . '`,';
		}
		$values = (is_array($value)) ? implode(',',array_map('intval', $value)) : $value;

		$query = rtrim($query, ',');
		$parameters = null;

		$query .= ' FROM `' . $this->table;
		$query .= '` WHERE `' . $searchBy . $this->primaryKey . '` IN(' . $values . ')';

		$query = (!is_null($whereOption)) ? $this->where($query, $whereOption) : $query;

		$query = (!is_null($sortOption)) ? $this->order($query, $sortOption) : $query;
		// return $query;
		$query = $this->query($query, $parameters);
		$query = $query->fetchAll(PDO::FETCH_ASSOC);

		$query = (empty($query[0]) && !empty($query[1])) ? $query[0] : $query; // Fix this statement to output the correct data without the need of extra indices
		return $query;
	}
}
