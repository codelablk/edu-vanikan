<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Helpers\VersionJson;
use Illuminate\Http\Request;
use Illuminate\Http\File as HttpFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;

class SystemUpdate extends Controller
{
    public function index()
    {
        $data = (new VersionJson())->fileInfo();
        return view('admin.system.update', compact('data'));
    }

    public function storeUpdateFile(Request $request)
    {
        $request->validate([
            "update_file" => "required|file|mimes:zip|max:200000"
        ], []);

        if (!class_exists('ZipArchive')) {
            return redirect()->to(route("admin.system.update.step_one"))->with(["warning" =>   __("Zip Extension Must be activated.")]);
        }

        //todo work for upload file
        if ($this->replaceUpdateFile($request->file("update_file"))) {
            return redirect()->to(route("admin.system.update.step_one"))->with(["success" => __("Successfully upload file")]);
        }

        return redirect()->back()->with(["warning" => __("The file you have uploaded it not valid!")]);
    }

    private  function  replaceUpdateFile($file)
    {
        $update_file = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        if ($update_file !== 'updater') {
            return false;
        }

        $uploaded_update_path = Storage::putFile('/update-file', $file);

        $getLatestUpdateFile = storage_path('app/' . $uploaded_update_path);
        $zipArchive = new \ZipArchive();
        $zipArchive->open($getLatestUpdateFile);

        $updatedFileLocation = "update-file/" . $update_file;

        $zipExtracted = $zipArchive->extractTo(storage_path('app/update-file'));

        if ($zipExtracted) {
            $zipArchive->close();
            //delete zip after extracted
            @unlink(storage_path('app/' . $uploaded_update_path));
            //todo move full folder into module_path folder
            $updateFiles = Storage::allFiles($updatedFileLocation);

            if (!in_array("update-file/" . $update_file . "/version.json", $updateFiles)) {
                Storage::deleteDirectory($updatedFileLocation);
                return false;
            }

            //todo get version.json file content
            $update_version_info = json_decode(file_get_contents(storage_path("app/update-file/" . $update_file . "/version.json")));

            $currentVersion =  (new VersionJson())->fileInfo();

            if (!property_exists($update_version_info, "previous_version") || ($currentVersion->version != $update_version_info->previous_version || $currentVersion->version == $update_version_info->version)) {
                Storage::deleteDirectory($updatedFileLocation);
                return false;
            }

            foreach ($updateFiles as $updateFile) {
                $folderName = pathinfo($updateFile, PATHINFO_DIRNAME);
                $fileName = pathinfo($updateFile, PATHINFO_FILENAME);
                if (str_contains($folderName, '.vscode') || str_contains($folderName, '.idea') || str_contains($folderName, '.fleet') || str_contains($folderName, '.git')) {
                    continue;
                }
                $file = new HttpFile(storage_path("app/" . $updateFile));
                $skipFiles = ['.DS_Store', '.gitkeep'];
                if (!in_array($fileName, $skipFiles)) {
                    $file->move(storage_path('../public/' . str_replace("update-file/", "", $folderName)));
                }
            }
        }

        Storage::deleteDirectory($updatedFileLocation);

        return true;
    }

    public function step1()
    {
        $sourcePath = public_path('updater/UpdateController.php');

        if (!file_exists($sourcePath)) {
            return redirect()->back()->with("warning", __('Something went wrong'));
        }

        // replace UpdaterController.php
        if (file_exists(base_path('/app/Http/Controllers/UpdateController.php'))) {
            unlink(base_path('/app/Http/Controllers/UpdateController.php'));
        }

        $destinationPath = base_path('app/Http/Controllers/UpdateController.php');

        if (!copy($sourcePath, $destinationPath)) {
            Session::flash("warning", __("Failed to copy file."));
        } else {
            Session::flash("success", __("Update codes has been inject."));
        }

        $version =  (new VersionJson('public/updater/version.json'))->fileInfo();
        return view('admin.system.step_two', compact('version'));
    }


    public function success()
    {
        return view('admin.system.success');
    }
}
