<?php

namespace App\Security\Contracts;

interface Rule
{
    public function name(): string;
    public function description(): string;
    public function scan(): array; // return array of issues
}
