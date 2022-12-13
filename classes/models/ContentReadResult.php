<?php

namespace models;

class ContentReadResult
{
    public string $content;
    public array $variables;

    public function __construct(string $content, array $variables)
    {
        $this->content = $content;
        $this->variables = $variables;
    }
}

class KeyValue
{
    public string $key;
    public string $value;

    public function __construct(string $key, string $value)
    {
        $this->key = $key;
        $this->value = $value;
    }
}
