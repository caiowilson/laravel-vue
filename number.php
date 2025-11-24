<?php

/* Create an array of 10 random numbers between 1 and 20;
Filter numbers below 10 (using either a loop or array_filter);
Output both the original array and the filtered array. */


$originalArray = [];

for ($i=0; $i<20; $i++) { 
    array_push($originalArray, rand(1, 20));
};

$belowArray = array_filter($originalArray, function (int $value): int {
    return $value<10? $value : false;
});
 

var_dump($originalArray, $belowArray);
die();


