<?php
declare(strict_types=1);

require __DIR__ . '/Fixture.php';

$site = new Fixture();
$root = $site->root;
$demo = "$root/site/plugins/demo";
mkdir("$demo/card", 0700, true);
file_put_contents("$root/site/settings.php", "<?php return ['minify_code'=>false, 'plugins'=>['cms'=>true,'demo'=>true]];");
file_put_contents("$demo/card/template.php", 'Demo card');
file_put_contents("$root/site/pages/projects/config.php", "<?php return ['template'=>'demo.card'];");
file_put_contents("$demo/key.php", '<input data-code name="<?= $inputName ?>" value="<?= $escape($value) ?>">');
file_put_contents("$demo/plugin.php", <<<'DEMO'
<?php
use Framework\Page\Page;
return [
	'templates'=>['card'=>'card'],
	'filters'=>['fields'=>fn($fields)=>['computed'=>'runtime'] + $fields],
	'cms.fieldTypes'=>['code'=>[
		'label'=>'Product code', 'view'=>__DIR__ . '/key.php',
		'validate'=>fn(string $value)=>str_starts_with($value, 'SKU-'),
	]],
	'hooks'=>[
		'pages.loaded'=>static function($repo){ $repo->add(Page::virtual('extra', $repo)); },
		'cms.saved'=>static fn($model, $fields)=>file_put_contents(__DIR__ . '/saved', $model->id() . '/' . ($fields['code'] ?? '')),
		'cms.created'=>static fn($target)=>file_put_contents(__DIR__ . '/created', $target),
	],
];
DEMO);
foreach (['json', 'php'] as $format) {
	$dir = "$root/site/pages/format-$format";
	mkdir($dir);
	file_put_contents("$dir/config.php", "<?php return ['data_format'=>'$format'];");
	file_put_contents("$dir/blueprint.php", "<?php return ['active'=>['type'=>'toggle'], 'price'=>['type'=>'number']];");
}
$projectDir = "$root/site/pages/projects";
file_put_contents("$projectDir/en.txt", "_price: 10\n-------");
$home = "$root/site/pages/home";
file_put_contents("$home/template.php", '<?= $page->code ?>|<?= $page->computed ?>|<?= $plugin("cms.render", $content->find("work/sample")) ?>');
file_put_contents("$home/blueprint.php", "<?php return ['code'=>['type'=>'code']];");
$site->request(200, '/');
check(is_file("$root/site/blueprint.php") && !isset((require "$root/site/blueprint.php")['fields']['computed']),
	'Development request failed to create the site blueprint from stored fields');
$csrf = inputValue($site->request(200), 'csrf');
$site->cli('cms.blueprints');
$homeUrl = '/panel?target=page/home';
$panel = $site->request(200, $homeUrl);
check(str_contains($panel, 'data-code name="values[0]"'), 'Missing custom field control');
check(str_contains($site->request(200, '/panel?target=blueprint/page/home'), 'value="code" selected>Product code</option>'), 'Missing custom field type in Blueprint');
check(!str_contains($panel, 'target=page%2Fextra'), 'Virtual page in editor');
$site->request(404, '/panel?target=page/extra');
$project = $site->request(200, '/panel?target=page/projects');
check(str_contains($project, 'Plugin · demo.card') && !str_contains($project, 'Missing demo.card'), 'Plugin template missing');
check(!file_exists("$demo/card/blueprint.php"), 'Editor modified plugin template');
foreach (['pages/projects', 'content/work'] as $dir) {
	check(!isset((require "$root/site/$dir/blueprint.php")['fields']['computed']), 'Computed field persisted');
}
$projectFields = (require "$projectDir/blueprint.php")['fields'];
check(isset($projectFields['price']) && !isset($projectFields['_price']), 'Duplicate shared control');
$save = ['csrf'=>$csrf, 'action'=>'save', 'version'=>inputValue($panel, 'version')];
$site->request(422, $homeUrl, $save + ['values'=>['bad']]);
check(!file_exists("$demo/saved"), 'Save event on failure');
$site->request(303, $homeUrl, $save + ['values'=>['SKU-9']]);
check(file_get_contents("$demo/saved") === 'home/SKU-9', 'Missing saved value');
check(str_contains($site->request(200, '/'), 'SKU-9|runtime|Private preview'), 'Missing local edit');
$site->request(303, post: ['csrf'=>$csrf, 'action'=>'page', 'slug'=>'intro', 'title'=>'Intro', 'template'=>'demo.card']);
check(file_get_contents("$demo/created") === 'page/intro', 'Missing creation event');
check(str_contains($site->request(200, '/intro'), 'Demo card'), 'Plugin template not applied');

$de = $homeUrl . '&lang=de';
$site->request(303, $de, [
	'csrf'=>$csrf, 'version'=>inputValue($site->request(200, $de), 'version'), 'values'=>['SKU-10'],
]);
check(str_contains(file_get_contents("$home/en.txt"), 'code: SKU-9') && str_contains(file_get_contents("$home/de.txt"), 'code: SKU-10'), 'Missing translations');
check(!str_contains(file_get_contents("$home/en.txt"), 'computed'), 'Persisted runtime field');
foreach (['json', 'php'] as $format) {
	$uri = "/panel?target=page/format-$format";
	$site->request(303, $uri, [
		'csrf'=>$csrf, 'version'=>inputValue($site->request(200, $uri), 'version'), 'values'=>['1', '42'],
	]);
	$file = "$root/site/pages/format-$format/en.$format";
	$fields = $format === 'php' ? require $file : json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
	check($fields['active'] === true && $fields['price'] === 42 && isset($fields['title']), 'Field types or untouched values lost');
}
unlink("$root/site/blueprint.php");
$site->cli('build');
check(str_contains(file_get_contents("$root/storage/dist/index.html"), 'SKU-9|runtime|Private preview'), 'Static render');
$site->cli('dev','off');
$site->request(404, '/panel');
check(str_contains($site->request(200, '/de'), 'SKU-10|runtime|Private preview'), 'Published production render');
check(!file_exists("$root/site/blueprint.php"), 'Production or static build scaffolded a site blueprint');
echo "CMS plugin and file rendering checks passed.\n";
