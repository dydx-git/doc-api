<?php

use wataridori\SFS\SimpleFuzzySearch;

class CustomFuzzySearch extends SimpleFuzzySearch
{
    public function getSearchData()
    {
        return $this->arrayData;
    }
}
