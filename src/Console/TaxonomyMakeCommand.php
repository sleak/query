<?php

namespace Sleak\Query\Console;

use Illuminate\Support\Str;
use Roots\Acorn\Console\Commands\GeneratorCommand;
use Sleak\Query\Support\PackageConfig;

class TaxonomyMakeCommand extends GeneratorCommand
{
    /**
     * The console command signature.
     *
     * @var string
     */
    protected $signature = 'make:taxonomy {name : The name of the taxonomy}
                            {--force : Overwrite any existing files}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new taxonomy registration class.';

    /**
     * The type of class being generated.
     *
     * @var string
     */
    protected $type = 'Taxonomy';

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
        $taxonomySlug = Str::kebab($singularName);

        // Ask for object types (post types)
        $objectTypes = $this->askForObjectTypes();

        // Ask if hierarchical (like categories) or flat (like tags)
        $hierarchical = $this->confirm('Is this taxonomy hierarchical? (like categories)', false);

        // Ask for other options
        $public = $this->confirm('Should this taxonomy be public?', true);
        $showUi = $this->confirm('Show in admin UI?', true);
        $showInRest = $this->confirm('Show in REST API?', true);
        $rewrite = $this->askForRewrite($taxonomySlug);

        // Ask for query var
        $queryVar = $this->ask('Query var (true/false/slug string)', 'true');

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

        $namespace = $this->rootNamespace().'Taxonomies';
        $taxonomyQualifiedName = $namespace.'\\'.$singularName.'Taxonomy';

        // Create Taxonomy class
        $this->createTaxonomyClass(
            $taxonomyQualifiedName,
            $singularName,
            $pluralName,
            $taxonomySlug,
            $objectTypes,
            $hierarchical,
            $public,
            $showUi,
            $showInRest,
            $rewrite,
            $queryVar
        );

        // Create Model class
        $modelQualifiedName = $namespace.'\\'.$singularName;
        $this->createModelClass(
            $modelQualifiedName,
            $singularName,
            $pluralName
        );

        $this->info("Taxonomy '{$singularName}' created successfully!");
        $this->line("  Registration: app/Taxonomies/{$singularName}Taxonomy.php");
        $this->line("  Entity: app/Taxonomies/{$singularName}.php");
    }

    /**
     * Ask for object types (post types) this taxonomy applies to
     *
     * @return array
     */
    protected function askForObjectTypes()
    {
        $this->info('Which post types should this taxonomy apply to?');
        $this->line('  (Enter comma-separated list, e.g., "post,page" or just "post")');

        $input = $this->ask('Post types', 'post');

        // Split by comma and trim each value
        $types = array_map('trim', explode(',', $input));

        // Format as PHP array string
        return $types;
    }

    /**
     * Ask for rewrite configuration
     *
     * @param  string  $taxonomySlug  The taxonomy slug (singular)
     * @return bool|array
     */
    protected function askForRewrite($taxonomySlug)
    {
        $this->info('Rewrite configuration:');
        $this->line('  false = no permalink rewrite');
        $this->line('  true = use taxonomy slug as permalink base (with translation support)');

        $input = $this->ask('Rewrite (true/false)', 'true');

        if ($input === 'false' || $input === false) {
            return false;
        }

        if ($input === 'true' || $input === true) {
            // Return array with slug and with_front for translation support
            $pluralSlug = Str::plural($taxonomySlug);
            $withFront = $this->confirm('With front? (adds permalink structure base)', true);
            $hierarchical = $this->confirm('Hierarchical? (allows parent/child URLs)', false);

            return [
                'slug' => $pluralSlug,
                'with_front' => $withFront,
                'hierarchical' => $hierarchical,
            ];
        }

        return false;
    }

    /**
     * Create the Taxonomy class
     *
     * @param  string  $qualifiedName
     * @param  string  $singularName
     * @param  string  $pluralName
     * @param  string  $taxonomySlug
     * @param  array  $objectTypes
     * @param  bool  $hierarchical
     * @param  bool  $public
     * @param  bool  $showUi
     * @param  bool  $showInRest
     * @param  bool|array  $rewrite
     * @param  bool  $queryVar
     * @return void
     */
    protected function createTaxonomyClass(
        $qualifiedName,
        $singularName,
        $pluralName,
        $taxonomySlug,
        $objectTypes,
        $hierarchical,
        $public,
        $showUi,
        $showInRest,
        $rewrite,
        $queryVar
    ) {
        $path = $this->getTaxonomyPath($singularName);

        if (! $this->option('force') && $this->files->exists($path)) {
            $this->error("Taxonomy already exists at {$path}");

            return;
        }

        $this->makeDirectory($path);

        $stub = $this->files->get($this->getTaxonomyStub());
        $this->replaceNamespace($stub, $qualifiedName);
        $stub = str_replace('DummyTaxonomyNameTaxonomy', $singularName.'Taxonomy', $stub);
        $stub = str_replace('DummyTaxonomyName::class', $singularName.'::class', $stub);
        $stub = str_replace('DummyTextDomain', PackageConfig::textDomain(), $stub);
        $stub = $this->replaceTaxonomyDetails(
            $stub,
            $singularName,
            $pluralName,
            $taxonomySlug,
            $objectTypes,
            $hierarchical,
            $public,
            $showUi,
            $showInRest,
            $rewrite,
            $queryVar
        );

        $this->files->put($path, $this->sortImports($stub));
    }

    /**
     * Replace taxonomy details in stub
     *
     * @param  string  $stub
     * @param  string  $singularName
     * @param  string  $pluralName
     * @param  string  $taxonomySlug
     * @param  array  $objectTypes
     * @param  bool  $hierarchical
     * @param  bool  $public
     * @param  bool  $showUi
     * @param  bool  $showInRest
     * @param  bool|array  $rewrite
     * @param  bool  $queryVar
     * @return string
     */
    protected function replaceTaxonomyDetails(
        $stub,
        $singularName,
        $pluralName,
        $taxonomySlug,
        $objectTypes,
        $hierarchical,
        $public,
        $showUi,
        $showInRest,
        $rewrite,
        $queryVar
    ) {
        // Calculate titles - use the name directly (not slug-based) for titles
        $singularTitle = $singularName; // e.g., "Category"
        $pluralTitle = $pluralName; // e.g., "Categories"

        // Format object types as PHP array
        $objectTypesString = "['".implode("', '", $objectTypes)."']";

        // Format rewrite
        if (is_bool($rewrite)) {
            $rewriteString = $rewrite ? 'true' : 'false';
        } elseif (is_array($rewrite)) {
            // Generate proper array format (slug will be translated in getRewriteSlug() method)
            $slug = $rewrite['slug'] ?? Str::plural($taxonomySlug);
            $withFront = isset($rewrite['with_front']) ? ($rewrite['with_front'] ? 'true' : 'false') : 'true';
            $hierarchicalRewrite = isset($rewrite['hierarchical']) ? ($rewrite['hierarchical'] ? 'true' : 'false') : 'false';

            $rewriteString = "[\n        'slug' => '".addslashes($slug)."',\n        'with_front' => {$withFront},\n        'hierarchical' => {$hierarchicalRewrite},\n    ]";
        } else {
            $rewriteString = var_export($rewrite, true);
        }

        // Format query var
        $queryVarString = is_bool($queryVar) ? ($queryVar ? 'true' : 'false') : "'".addslashes($queryVar)."'";

        // Replace in order: longest placeholders first to avoid partial replacements
        $replacements = [
            'DummyTaxonomyPluralTitle' => $pluralTitle,
            'DummyTaxonomyPluralSlug' => Str::plural($taxonomySlug),
            'DummyTaxonomyPlural' => $pluralName,
            'DummyTaxonomyTitle' => $singularTitle,
            'DummyTaxonomyName' => $singularName,
            'DummyTaxonomySlug' => $taxonomySlug,
            'DummyObjectType' => $objectTypesString,
            'DummyHierarchical' => $hierarchical ? 'true' : 'false',
            'DummyPublic' => $public ? 'true' : 'false',
            'DummyShowUi' => $showUi ? 'true' : 'false',
            'DummyShowInRest' => $showInRest ? 'true' : 'false',
            'DummyRewrite' => $rewriteString,
            'DummyQueryVar' => $queryVarString,
        ];

        foreach ($replacements as $search => $replace) {
            $stub = str_replace($search, $replace, $stub);
        }

        return $stub;
    }

    /**
     * Create the Model class
     *
     * @param  string  $qualifiedName
     * @param  string  $singularName
     * @param  string  $pluralName
     * @return void
     */
    protected function createModelClass(
        $qualifiedName,
        $singularName,
        $pluralName
    ) {
        $path = $this->getModelPath($singularName);

        if (! $this->option('force') && $this->files->exists($path)) {
            $this->error("Model already exists at {$path}");

            return;
        }

        $this->makeDirectory($path);

        $stub = $this->files->get($this->getModelStub());
        $this->replaceNamespace($stub, $qualifiedName);
        // Replace the class name (DummyTaxonomyName -> actual name)
        $stub = str_replace('DummyTaxonomyName', $singularName, $stub);
        $stub = str_replace('DummyTextDomain', PackageConfig::textDomain(), $stub);

        $this->files->put($path, $this->sortImports($stub));
    }

    /**
     * Get the Taxonomy class path
     *
     * @param  string  $pluralName
     * @return string
     */
    protected function getTaxonomyPath($singularName)
    {
        return app_path('Taxonomies/'.$singularName.'Taxonomy.php');
    }

    /**
     * Get the Model class path
     *
     * @param  string  $pluralName
     * @param  string  $singularName
     * @return string
     */
    protected function getModelPath($singularName)
    {
        return app_path('Taxonomies/'.$singularName.'.php');
    }

    /**
     * Get the stub file for Taxonomy
     *
     * @return string
     */
    protected function getTaxonomyStub()
    {
        return $this->resolveStub('taxonomy/taxonomy');
    }

    /**
     * Get the stub file for Model
     *
     * @return string
     */
    protected function getModelStub()
    {
        return $this->resolveStub('taxonomy/model');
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
        return $rootNamespace.'\\Taxonomies';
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
