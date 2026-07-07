<?php
require __DIR__ . '/../vendor/autoload.php';
use Illuminate\Http\Request;

// Simple Request substitute providing validate() used in controller
class FakeRequest extends Request {
    public function validate(array $rules) {
        $data = [];
        foreach ($rules as $k => $v) {
            $data[$k] = null;
        }
        return $data;
    }
}

$app = require __DIR__ . '/../bootstrap/app.php';
Illuminate\Container\Container::setInstance($app);
if (class_exists('Illuminate\Support\Facades\Facade')) {
    Illuminate\Support\Facades\Facade::setFacadeApplication($app);
}
// minimal config
$cfg = include __DIR__.'/../config/prediction.php';
// force csv_path to resources template for this debug run
$cfg['csv_path'] = 'resources/data-templates/dataperminggutes.csv';
$configRepo = new Illuminate\Config\Repository(['prediction'=>$cfg]);
$app->instance('config', $configRepo);

$controller = $app->make(\App\Http\Controllers\UnitController::class);
$req = FakeRequest::create('/api/unit/dashboard-predictions', 'GET', []);
$res = $controller->getDashboardPredictions($req);
// $res may be JsonResponse
if (method_exists($res, 'getContent')) {
    echo $res->getContent();
} else {
    var_export($res);
}

