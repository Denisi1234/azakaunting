#!/usr/bin/env php
<?php
/**
 * Quick test to verify the fix for the save_value type issue
 */

require 'vendor/autoload.php';

// Test that the method signatures are correct
$reflection = new ReflectionMethod('App\\Models\\Sale', 'save_value');

// Check the parameter type
$param = $reflection->getParameters()[0];
$type = $param->getType();

if ($type === null) {
    echo "ERROR: save_value method has no type hint for first parameter\n";
    exit(1);
}

// Check if it's nullable
$types = $type->getTypes();
if (count($types) !== 1) {
    echo "ERROR: save_value method should have exactly one type hint for first parameter\n";
    exit(1);
}

$typeName = $types[0]->getName();
if (!in_array($typeName, ['int', 'int|null'])) {
    echo "ERROR: save_value method first parameter should be int or int|null, got $typeName\n";
    exit(1);
}

if ($typeName === 'int|null' || $types[0]->allowsNull()) {
    echo "SUCCESS: save_value method first parameter is nullable (int|null)\n";
} else {
    echo "SUCCESS: save_value method first parameter is int\n";
}

// Check clear_suspended_sale_detail method
$reflection2 = new ReflectionMethod('App\\Models\\Sale', 'clear_suspended_sale_detail');
$param2 = $reflection2->getParameters()[0];
$type2 = $param2->getType();

if ($type2 === null) {
    echo "ERROR: clear_suspended_sale_detail method has no type hint for parameter\n";
    exit(1);
}

$types2 = $type2->getTypes();
if (count($types2) !== 1) {
    echo "ERROR: clear_suspended_sale_detail method should have exactly one type hint\n";
    exit(1);
}

$typeName2 = $types2[0]->getName();
if (!in_array($typeName2, ['int', 'int|null'])) {
    echo "ERROR: clear_suspended_sale_detail method parameter should be int or int|null, got $typeName2\n";
    exit(1);
}

if ($typeName2 === 'int|null' || $types2[0]->allowsNull()) {
    echo "SUCCESS: clear_suspended_sale_detail method parameter is nullable (int|null)\n";
} else {
    echo "SUCCESS: clear_suspended_sale_detail method parameter is int\n";
}

// Check save_customer_rewards method
$reflection3 = new ReflectionMethod('App\\Models\\Sale', 'save_customer_rewards');
$param3 = $reflection3->getParameters()[1]; // sale_id is the second parameter
$type3 = $param3->getType();

if ($type3 === null) {
    echo "ERROR: save_customer_rewards method has no type hint for sale_id parameter\n";
    exit(1);
}

$types3 = $type3->getTypes();
if (count($types3) !== 1) {
    echo "ERROR: save_customer_rewards method should have exactly one type hint for sale_id\n";
    exit(1);
}

$typeName3 = $types3[0]->getName();
if (!in_array($typeName3, ['int', 'int|null'])) {
    echo "ERROR: save_customer_rewards method sale_id parameter should be int or int|null, got $typeName3\n";
    exit(1);
}

if ($typeName3 === 'int|null' || $types3[0]->allowsNull()) {
    echo "SUCCESS: save_customer_rewards method sale_id parameter is nullable (int|null)\n";
} else {
    echo "SUCCESS: save_customer_rewards method sale_id parameter is int\n";
}

// Check get_dinner_table method
$reflection4 = new ReflectionMethod('App\\Models\\Sale', 'get_dinner_table');
$param4 = $reflection4->getParameters()[0];
$type4 = $param4->getType();

if ($type4 === null) {
    echo "ERROR: get_dinner_table method has no type hint for parameter\n";
    exit(1);
}

$types4 = $type4->getTypes();
if (count($types4) !== 1) {
    echo "ERROR: get_dinner_table method should have exactly one type hint\n";
    exit(1);
}

$typeName4 = $types4[0]->getName();
if (!in_array($typeName4, ['int', 'int|null'])) {
    echo "ERROR: get_dinner_table method parameter should be int or int|null, got $typeName4\n";
    exit(1);
}

if ($typeName4 === 'int|null' || $types4[0]->allowsNull()) {
    echo "SUCCESS: get_dinner_table method parameter is nullable (int|null)\n";
} else {
    echo "SUCCESS: get_dinner_table method parameter is int\n";
}

echo "\nAll type checks passed!\n";
