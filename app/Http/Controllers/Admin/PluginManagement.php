<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Helpers\Plugins\ManagePlugin;
use Illuminate\Http\Request;
use Illuminate\Http\File as HttpFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class PluginManagement extends Controller
{
    public function index()
    {
        $pluginList = ManagePlugin::getPluginLists();

        return view('admin.plugins.index', compact('pluginList'));
    }

    public function storePlugin(Request $request)
    {
        $request->validate([
            "plugin_file" => "required|file|mimes:zip|max:200000"
        ], []);

        if (!class_exists('ZipArchive')) {
            return redirect()->to(route("admin.plugins.index"))->with(["warning" =>   __("Zip Extension Must be activated.")]);
        }
        //todo work for upload plugin
        //todo validate the plugin file is valid or not.. it has contain nazmart meta data or not
        if ($this->replacePluginFile($request->file("plugin_file"))) {
            $file_name = pathinfo($request->file("plugin_file")->getClientOriginalName(), PATHINFO_FILENAME);
            return redirect()->to(route("admin.plugins.index"))->with(["success" => $file_name . " " . __("upload success, now you can activate the plugin from here")]);
        }

        return back()->with(["success" => __("The file you have uploaded it not a valid plugin..")]);
        //todo if plugin file uploaded show option to active that plugin.. or redirect theme to all plugins page

    }

    private  function  replacePluginFile($file)
    {
        $plugin_name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

        $uploaded_plugin_path = Storage::putFile('/plugins-file', $file);

        $getLatestUpdateFile = storage_path('app/' . $uploaded_plugin_path);
        $zipArchive = new \ZipArchive();
        $zipArchive->open($getLatestUpdateFile);

        $updatedFileLocation = "plugins-file/" . $plugin_name;

        $zipExtracted = $zipArchive->extractTo(storage_path('app/plugins-file'));

        if ($zipExtracted) {
            $zipArchive->close();
            //delete zip after extracted
            @unlink(storage_path('app/' . $uploaded_plugin_path));
            //todo move full folder into module_path folder
            $updateFiles = Storage::allFiles($updatedFileLocation);
            if (!in_array("plugins-file/" . $plugin_name . "/module.json", $updateFiles)) {
                return false;
            }
            //todo get modules.json file content
            $plugin_info = json_decode(file_get_contents(storage_path("app/plugins-file/" . $plugin_name . "/module.json")));

            // if (!property_exists($plugin_info, "nazmartMetaData")) {
            //     return false;
            // }


            foreach ($updateFiles as $updateFile) {
                $folderName = pathinfo($updateFile, PATHINFO_DIRNAME);
                $fileName = pathinfo($updateFile, PATHINFO_FILENAME);
                if (str_contains($folderName, '.vscode') || str_contains($folderName, '.idea') || str_contains($folderName, '.fleet') || str_contains($folderName, '.git')) {
                    continue;
                }
                $file = new HttpFile(storage_path("app/" . $updateFile));
                $skipFiles = ['.DS_Store', '.gitkeep'];
                if (!in_array($fileName, $skipFiles)) {
                    $file->move(storage_path('../Modules/' . str_replace("plugins-file/", "", $folderName)));
                }
            }
        }

        Storage::deleteDirectory($updatedFileLocation);

        return true;
    }

    // public function delete_plugin(Request $request)
    // {
    //     $request->validate([
    //         "plugin" => "required|string"
    //     ]);
    //     //todo:: remove this name from modules_status.json file
    //     File::deleteDirectory(module_path(implode("", explode(" ", $request->plugin))));
    //     return response()->json("ok");
    // }

    public function changeStatus(Request $request)
    {
        $request->validate([
            "plugin" => "required|string",
            "status" => "required|string",
        ]);
        $status = $request->status == 1 ? false : true;

        ManagePlugin::getPluginInfo(implode("", explode(" ", $request->plugin)))->changePluginStatus($status)->saveModuleListFile();
        ManagePlugin::runPluginDatabase($request->plugin, $status);
        // php artisan module:publish {js/css file publish korar jonno ei command dite hove} 
        return response()->json("success");
    }
}
