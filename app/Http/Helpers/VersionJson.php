<?php

namespace App\Http\Helpers;


class VersionJson
{
  protected array|string|object $fileContents;
  protected  string $fileName;

  public function __construct($fileName = null)
  {
    $this->fileName = $fileName ?? "version.json";
    if ($this->checkFileExists()) {
      $this->setFileContent();
    }
  }

  public function fileInfo()
  {
    $data = $this->getFileContent();

    $infoObject  = new \stdClass;
    $infoObject->version = $data->version;
    $infoObject->previous_version = $data->previous_version ?? $data->version;
    $infoObject->release_date = $data->release_date;
    return $infoObject;
  }
  public function deliciousCamelcase($str)
  {
    $formattedStr = '';
    $re = '/
          (?<=[a-z])
          (?=[A-Z])
        | (?<=[A-Z])
          (?=[A-Z][a-z])
        /x';
    $a = preg_split($re, $str);
    $formattedStr = implode(' ', $a);
    return $formattedStr;
  }

  private function getFileContent()
  {
    return $this->fileContents;
  }
  private function getFilePath()
  {
    return base_path($this->fileName);
  }
  private function  checkFileExists()
  {
    return file_exists($this->getFilePath()) && !is_dir($this->getFilePath());
  }

  private function setFileContent()
  {
    return $this->fileContents = json_decode(file_get_contents(base_path($this->fileName)));
  }
}
