<?php

use wataridori\SFS\SimpleFuzzySearch;

class CustomFuzzySearch extends SimpleFuzzySearch
{
    public function getSearchData()
    {
        return $this->arrayData;
    }

    public function iterativeBreakSearch(string $subject = null, array $unsuccessfulSearchTerms = [])
    {
        if (!$subject) {
            return [[], []];
        }

        $results = [];
        if (!$this->isNameTooLong($subject)) {
            $results = $this->search($subject);
        }
        $i = -1;
        while (!$results) {
            if ($i < -3) {
                break;
            }
            $modifiedDesignName = explode(' ', $subject, $i);
            $i--;
            if (count($modifiedDesignName) < 1) {
                break;
            }
            $modifiedDesignName = trim(implode(' ', $modifiedDesignName));
            if (!$modifiedDesignName) {
                continue;
            }
            if (in_array($modifiedDesignName, $unsuccessfulSearchTerms)) {
                break;
            }
            if (strlen($modifiedDesignName) > 30) {
                $unsuccessfulSearchTerms[] = $modifiedDesignName;
                continue;
            }
            $results = $this->search($modifiedDesignName);
            if (!$results) {
                $unsuccessfulSearchTerms[] = $modifiedDesignName;
                continue;
            }
            if (count($results) > 5) {
                $results = [];
                break;
            }
        }

        $j = 2;
        while (!$results) {
            if ($j > 5) {
                break;
            }
            $modifiedDesignName = explode(' ', $subject, $j);
            $j++;
            $modifiedDesignName = end($modifiedDesignName);
            if (!$modifiedDesignName) {
                continue;
            }
            if (in_array($modifiedDesignName, $unsuccessfulSearchTerms)) {
                break;
            }
            if (strlen($modifiedDesignName) > 30) {
                $unsuccessfulSearchTerms[] = $modifiedDesignName;
                continue;
            }
            $results = $this->search($modifiedDesignName);
            if (!$results) {
                $unsuccessfulSearchTerms[] = $modifiedDesignName;
                continue;
            }
            if (count($results) > 5) {
                $results = [];
                break;
            }
        }

        if (!$results) {
            $unsuccessfulSearchTerms[] = $subject;
        }

        return [$results, $unsuccessfulSearchTerms];
    }

    public function isNameTooLong($possibleDesignName)
    {
        return strlen($possibleDesignName) > 50 || strlen(preg_replace('/\S/', '', $possibleDesignName)) > 3;
    }
}
