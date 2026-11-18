<?php

namespace Sleak\Query\Console;

use Illuminate\Support\Str;
use Roots\Acorn\Console\Commands\GeneratorCommand;
use Sleak\Query\Support\PackageConfig;

class PostTypeMakeCommand extends GeneratorCommand
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'make:posttype {name : The name of the post type}
                            {--force : Overwrite any existing files}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new post type with registration and model classes.';

    /**
     * The type of class being generated.
     *
     * @var string
     */
    protected $type = 'PostType';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $input = $this->getNameInput();
        $singularName = Str::singular(Str::studly($input));
        $pluralName = Str::plural(Str::studly($input));
        $postTypeSlug = Str::kebab($singularName);
        $pluralSlug = Str::plural($postTypeSlug);

        // Ask for menu icon
        $menuIcon = $this->ask('Menu icon (dashicon)', 'dashicons-admin-generic');

        // Ask for visibility options
        $public = $this->confirm('Should this post type be public?', false);
        $publiclyQueryable = $this->confirm('Should this post type be publicly queryable?', false);
        $showUi = $this->confirm('Show in admin UI?', true);
        $showInMenu = $this->confirm('Show in admin menu?', true);
        $showInRest = $this->confirm('Show in REST API?', true);

        // Ask for supports (post type features)
        $supports = $this->askForSupports();

        // Ask for archive and hierarchical
        $hasArchive = $this->confirm('Has archive page?', false);
        $hierarchical = $this->confirm('Is this post type hierarchical? (like pages)', false);

        // Ask for rewrite
        $rewrite = $this->askForRewrite($postTypeSlug, $pluralSlug);

        // Ask for menu position
        $menuPosition = $this->ask('Menu position (integer, or leave empty for default)', null);
        $menuPosition = $menuPosition !== null && $menuPosition !== '' ? (int) $menuPosition : null;

        // Ask for capability type
        $capabilityType = $this->ask('Capability type', 'post');

        // Ask for query var
        $queryVar = $this->ask('Query var (true/false/slug string)', 'false');

        // Convert string "true" or "false" to boolean
        if (is_string($queryVar)) {
            $lowerValue = strtolower(trim($queryVar));
            if ($lowerValue === 'true') {
                $queryVar = true;
            } elseif ($lowerValue === 'false' || $lowerValue === '') {
                $queryVar = false;
            }
            // Otherwise keep as string (custom query var name)
        }

        // Flat files in App\PostTypes, matching Post, Page, and Attachment.
        $namespace = $this->rootNamespace().'PostTypes';
        $postTypeQualifiedName = $namespace.'\\'.$singularName.'Type';
        $modelQualifiedName = $namespace.'\\'.$singularName;

        // Create PostType class
        $this->createPostTypeClass(
            $postTypeQualifiedName,
            $singularName,
            $pluralName,
            $postTypeSlug,
            $menuIcon,
            $public,
            $publiclyQueryable,
            $showUi,
            $showInMenu,
            $showInRest,
            $supports,
            $hasArchive,
            $hierarchical,
            $rewrite,
            $menuPosition,
            $capabilityType,
            $queryVar
        );

        // Create Model class
        $this->createModelClass($modelQualifiedName, $singularName, $pluralName);

        $this->info("Post type '{$singularName}' created successfully!");
        $this->line("  Registration: app/PostTypes/{$singularName}Type.php");
        $this->line("  Model: app/PostTypes/{$singularName}.php");
    }

    /**
     * Ask for post type supports (features)
     *
     * @return array
     */
    protected function askForSupports()
    {
        $this->info('Which features should this post type support?');
        $this->line('  Common options: title, editor, thumbnail, excerpt, custom-fields, revisions, comments, author');
        $this->line('  (Enter comma-separated list, e.g., "title,editor,thumbnail" or press Enter for default)');

        $input = $this->ask('Supports', 'title,editor,thumbnail,excerpt,custom-fields,revisions');

        // Split by comma and trim each value
        $supports = array_map('trim', explode(',', $input));

        return $supports;
    }

    /**
     * Ask for rewrite configuration
     *
     * @param  string  $postTypeSlug  The post type slug (singular)
     * @param  string  $pluralSlug  The plural slug
     * @return bool|array
     */
    protected function askForRewrite($postTypeSlug, $pluralSlug)
    {
        $this->info('Rewrite configuration:');
        $this->line('  false = no permalink rewrite');
        $this->line('  true = use post type slug as permalink base (with translation support)');
        $this->line('  array = custom rewrite rules');

        $input = $this->ask('Rewrite (true/false/array)', 'false');

        if ($input === 'false' || $input === false) {
            return false;
        }

        if ($input === 'true' || $input === true) {
            // Return array with slug and with_front for translation support
            $withFront = $this->confirm('With front? (adds permalink structure base)', true);
            $pages = $this->confirm('Pages? (enables pagination)', true);
            $feeds = $this->confirm('Feeds? (enables feed endpoints)', true);

            return [
                'slug' => $pluralSlug,
                'with_front' => $withFront,
                'pages' => $pages,
                'feeds' => $feeds,
            ];
        }

        // If array is selected, ask for rewrite details
        if (strtolower($input) === 'array') {
            $slug = $this->ask('Rewrite slug', $pluralSlug);
            $withFront = $this->confirm('With front? (adds permalink structure base)', true);
            $pages = $this->confirm('Pages? (enables pagination)', true);
            $feeds = $this->confirm('Feeds? (enables feed endpoints)', true);

            return [
                'slug' => $slug,
                'with_front' => $withFront,
                'pages' => $pages,
                'feeds' => $feeds,
            ];
        }

        return false;
    }

    /**
     * Create the PostType class
     *
     * @param  string  $qualifiedName
     * @param  string  $singularName
     * @param  string  $pluralName
     * @param  string  $postTypeSlug
     * @param  string  $menuIcon
     * @param  bool  $public
     * @param  bool  $publiclyQueryable
     * @param  bool  $showUi
     * @param  bool  $showInMenu
     * @param  bool  $showInRest
     * @param  array  $supports
     * @param  bool  $hasArchive
     * @param  bool  $hierarchical
     * @param  bool|array  $rewrite
     * @param  int|null  $menuPosition
     * @param  string  $capabilityType
     * @param  bool|string  $queryVar
     * @return void
     */
    protected function createPostTypeClass(
        $qualifiedName,
        $singularName,
        $pluralName,
        $postTypeSlug,
        $menuIcon,
        $public,
        $publiclyQueryable,
        $showUi,
        $showInMenu,
        $showInRest,
        $supports,
        $hasArchive,
        $hierarchical,
        $rewrite,
        $menuPosition,
        $capabilityType,
        $queryVar
    ) {
        $path = $this->getPostTypePath($singularName);

        if (! $this->option('force') && $this->files->exists($path)) {
            $this->error("PostType already exists at {$path}");

            return;
        }

        $this->makeDirectory($path);

        $stub = $this->files->get($this->getPostTypeStub());
        $this->replaceNamespace($stub, $qualifiedName);
        // Replace the class name first (DummyPostTypeNamePostType -> PostType) before other replacements
        $stub = str_replace('DummyPostTypeNamePostType', $singularName.'Type', $stub);
        $stub = str_replace('DummyPostTypeName::class', $singularName.'::class', $stub);
        $stub = str_replace('DummyTextDomain', PackageConfig::textDomain(), $stub);
        $stub = $this->replacePostTypeDetails(
            $stub,
            $singularName,
            $postTypeSlug,
            $menuIcon,
            $public,
            $publiclyQueryable,
            $showUi,
            $showInMenu,
            $showInRest,
            $supports,
            $hasArchive,
            $hierarchical,
            $rewrite,
            $menuPosition,
            $capabilityType,
            $queryVar
        );

        $this->files->put($path, $this->sortImports($stub));
    }

    /**
     * Create the Model class
     *
     * @param  string  $qualifiedName
     * @param  string  $singularName
     * @param  string  $pluralName
     * @return void
     */
    protected function createModelClass($qualifiedName, $singularName, $pluralName)
    {
        $path = $this->getModelPath($singularName);

        if (! $this->option('force') && $this->files->exists($path)) {
            $this->error("Model already exists at {$path}");

            return;
        }

        $this->makeDirectory($path);

        $stub = $this->files->get($this->getModelStub());
        $this->replaceNamespace($stub, $qualifiedName);
        $this->replaceClass($stub, $singularName);
        // For model stub, we only need basic replacements
        $stub = str_replace('DummyPostTypeSlug', Str::kebab($singularName), $stub);
        $stub = str_replace('DummyPostTypeName', $singularName, $stub);
        $stub = str_replace('DummyTextDomain', PackageConfig::textDomain(), $stub);

        $this->files->put($path, $this->sortImports($stub));
    }

    /**
     * Replace post type details in stub
     *
     * @param  string  $stub
     * @param  string  $singularName
     * @param  string  $postTypeSlug
     * @param  string  $menuIcon
     * @param  bool  $public
     * @param  bool  $publiclyQueryable
     * @param  bool  $showUi
     * @param  bool  $showInMenu
     * @param  bool  $showInRest
     * @param  array  $supports
     * @param  bool  $hasArchive
     * @param  bool  $hierarchical
     * @param  bool|array  $rewrite
     * @param  int|null  $menuPosition
     * @param  string  $capabilityType
     * @param  bool|string  $queryVar
     * @return string
     */
    protected function replacePostTypeDetails(
        $stub,
        $singularName,
        $postTypeSlug,
        $menuIcon,
        $public,
        $publiclyQueryable,
        $showUi,
        $showInMenu,
        $showInRest,
        $supports,
        $hasArchive,
        $hierarchical,
        $rewrite,
        $menuPosition,
        $capabilityType,
        $queryVar
    ) {
        $pluralName = Str::plural($singularName);
        $pluralSlug = Str::plural($postTypeSlug);

        // Calculate titles - use the name directly (not slug-based) for titles
        $singularTitle = $singularName; // e.g., "Car"
        $pluralTitle = $pluralName; // e.g., "Cars"

        // Format supports as PHP array
        $supportsString = "[\n        '".implode("',\n        '", $supports)."'\n    ]";

        // Format rewrite
        if (is_bool($rewrite)) {
            $rewriteString = $rewrite ? 'true' : 'false';
        } elseif (is_array($rewrite)) {
            // Generate proper array format (slug will be translated in getRewrite() method)
            $slug = $rewrite['slug'] ?? $pluralSlug;
            $withFront = isset($rewrite['with_front']) ? ($rewrite['with_front'] ? 'true' : 'false') : 'true';
            $pages = isset($rewrite['pages']) ? ($rewrite['pages'] ? 'true' : 'false') : 'true';
            $feeds = isset($rewrite['feeds']) ? ($rewrite['feeds'] ? 'true' : 'false') : 'true';

            $rewriteString = "[\n        'slug' => '".addslashes($slug)."',\n        'with_front' => {$withFront},\n        'pages' => {$pages},\n        'feeds' => {$feeds},\n    ]";
        } else {
            $rewriteString = var_export($rewrite, true);
        }

        // Format menu position
        $menuPositionString = $menuPosition !== null ? (string) $menuPosition : 'null';

        // Format query var
        $queryVarString = is_bool($queryVar) ? ($queryVar ? 'true' : 'false') : "'".addslashes($queryVar)."'";

        // Format capability type
        $capabilityTypeString = "'".addslashes($capabilityType)."'";

        // Replace in order: longest placeholders first to avoid partial replacements
        // IMPORTANT: DummyPubliclyQueryable must come before DummyPublic to avoid partial replacement
        $replacements = [
            'DummyPostTypePluralTitle' => $pluralTitle,
            'DummyPostTypePluralSlug' => $pluralSlug,
            'DummyPubliclyQueryable' => $publiclyQueryable ? 'true' : 'false',
            'DummyPostTypePlural' => $pluralName,
            'DummyPostTypeTitle' => $singularTitle,
            'DummyPostTypeName' => $singularName,
            'DummyPostTypeSlug' => $postTypeSlug,
            'DummyMenuIcon' => $menuIcon,
            'DummyShowInRest' => $showInRest ? 'true' : 'false',
            'DummyShowInMenu' => $showInMenu ? 'true' : 'false',
            'DummyShowUi' => $showUi ? 'true' : 'false',
            'DummySupports' => $supportsString,
            'DummyHasArchive' => $hasArchive ? 'true' : 'false',
            'DummyHierarchical' => $hierarchical ? 'true' : 'false',
            'DummyPublic' => $public ? 'true' : 'false',
            'DummyRewrite' => $rewriteString,
            'DummyMenuPosition' => $menuPositionString,
            'DummyCapabilityType' => $capabilityTypeString,
            'DummyQueryVar' => $queryVarString,
        ];

        foreach ($replacements as $search => $replace) {
            $stub = str_replace($search, $replace, $stub);
        }

        return $stub;
    }

    /**
     * Get the registration class path.
     *
     * @param  string  $singularName
     * @return string
     */
    protected function getPostTypePath($singularName)
    {
        return app_path('PostTypes/'.$singularName.'Type.php');
    }

    /**
     * Get the façade model path.
     *
     * @param  string  $singularName
     * @return string
     */
    protected function getModelPath($singularName)
    {
        return app_path('PostTypes/'.$singularName.'.php');
    }

    /**
     * Get the stub file for PostType
     *
     * @return string
     */
    protected function getPostTypeStub()
    {
        return $this->resolveStub('post-type/post-type');
    }

    /**
     * Get the stub file for Model
     *
     * @return string
     */
    protected function getModelStub()
    {
        return $this->resolveStub('post-type/model');
    }

    /**
     * Get the resolved stub file path
     *
     * @param  string  $name
     * @return string
     */
    protected function resolveStub($name)
    {
        $path = '/'.$name.'.stub';

        return $this->files->exists($stubsPath = base_path('stubs').$path)
            ? $stubsPath
            : dirname(__DIR__, 2).'/stubs'.$path;
    }

    /**
     * Get the default namespace for the class.
     *
     * @param  string  $rootNamespace
     * @return string
     */
    protected function getDefaultNamespace($rootNamespace)
    {
        return $rootNamespace.'\\PostTypes';
    }

    /**
     * Get the stub file for the generator.
     *
     * @return string
     */
    protected function getStub()
    {
        // Not used, but required by parent
        return '';
    }
}
