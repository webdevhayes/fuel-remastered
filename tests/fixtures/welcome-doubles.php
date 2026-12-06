<?php
class Controller {}
class View { public static function forge($name) { return 'view:'.$name; } }
class Response { public static function forge($body,$status=200) { return [$body,$status]; } }
class Presenter {
 public $name;
 public $title;
 public $parameter;
 public static function forge($name) { return 'presenter:'.$name; }
 public function request() { return $this; }
 public function param($key,$default) { return $this->parameter ?? $default; }
}
