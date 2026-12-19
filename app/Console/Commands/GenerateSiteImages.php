<?php

namespace App\Console\Commands;

use App\Models\GalleryImage;
use App\Models\Product;
use App\Models\SiteSection;
use App\Services\ImageGeneration\ImageGenerationException;
use App\Services\ImageGenerator;
use App\Support\SiteContent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Signature('imagenes:generar
    {--solo=* : Grupos a generar: hero, productos, espacio, galeria (por defecto, todos)}
    {--galeria=4 : Cantidad de fotos nuevas para la galería}
    {--reemplazar : Reemplazar también imágenes ya subidas desde el panel}
    {--simular : Mostrar lo que se generaría sin llamar al servicio}')]
#[Description('Genera con IA las imágenes del sitio (hero, carta, espacio y galería) y las registra en CREDITS.md')]
class GenerateSiteImages extends Command
{
    /** @var list<string> */
    private const GROUPS = ['hero', 'productos', 'espacio', 'galeria'];

    /** @var array<string, string> */
    private const PRODUCT_PROMPTS = [
        'café' => 'Taza de café de especialidad con latte art, vista cenital sobre mesa de madera clara',
        'panadería' => 'Medialunas recién horneadas y tostados de pan de masa madre en una tabla de madera',
        'pastelería' => 'Postres caseros de pastelería: porción de torta, cookies y brownie en platos de cerámica',
        'cocina' => 'Plato de brunch con tostado, huevos y palta servido en cerámica artesanal',
    ];

    /** @var list<string> */
    private const GALLERY_PROMPTS = [
        'Interior acogedor de una cafetería con mesas de madera, plantas y luz de ventana',
        'Barra de café con máquina de espresso y tazas apiladas, ambiente cálido',
        'Mesa con dos cafés y medialunas junto a una ventana por la mañana',
        'Detalle de granos de café tostado y una prensa de vidrio sobre lino crema',
        'Vitrina de pastelería con tortas y cookies caseras',
        'Rincón de lectura en una cafetería con sillón, libro y taza humeante',
    ];

    /** @var list<string> */
    private array $generated = [];

    public function handle(ImageGenerator $generator): int
    {
        $groups = $this->option('solo') ?: self::GROUPS;
        $unknownGroups = array_diff($groups, self::GROUPS);

        if ($unknownGroups !== []) {
            $this->error('Grupos desconocidos: '.implode(', ', $unknownGroups).'. Opciones: '.implode(', ', self::GROUPS).'.');

            return self::INVALID;
        }

        $simulate = (bool) $this->option('simular');

        if (! $simulate && ! $generator->isEnabled()) {
            $this->error($generator->disabledReason());

            return self::FAILURE;
        }

        $jobs = $this->plannedJobs($groups);

        if ($jobs === []) {
            $this->info('No hay imágenes para generar. Usá --reemplazar para regenerar las existentes.');

            return self::SUCCESS;
        }

        $this->table(['Destino', 'Descripción'], array_map(fn (array $job): array => [$job['target'], Str::limit($job['prompt'], 90)], $jobs));

        if ($simulate) {
            return self::SUCCESS;
        }

        if (! $this->confirm('Se van a generar '.count($jobs).' imágenes con el servicio de IA (puede tener costo). ¿Continuar?', true)) {
            return self::SUCCESS;
        }

        $failures = 0;

        foreach ($jobs as $job) {
            $this->components->task($job['target'], function () use ($generator, $job, &$failures): bool {
                try {
                    $path = $generator->generateAndStore($job['prompt'], $job['directory'], $job['orientation']);
                } catch (ImageGenerationException $exception) {
                    $failures++;
                    $this->newLine();
                    $this->components->warn($exception->getMessage());

                    return false;
                }

                ($job['apply'])($path);
                $generator->recordCredit($job['target'], $path, $job['prompt']);
                $this->generated[] = $path;

                return true;
            });
        }

        SiteContent::flush();

        $this->info(count($this->generated).' imágenes generadas'.($failures > 0 ? ", {$failures} con error." : '.'));

        return $failures > 0 && $this->generated === [] ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param  list<string>  $groups
     * @return list<array{target: string, prompt: string, directory: string, orientation: 'square'|'landscape'|'portrait', apply: callable(string): void}>
     */
    private function plannedJobs(array $groups): array
    {
        $jobs = [];

        if (in_array('hero', $groups, true)) {
            $jobs = [...$jobs, ...$this->sectionJobs('hero', 'image', 'Taza de café humeante en luz cálida de la mañana sobre fondo crema liso')];
        }

        if (in_array('productos', $groups, true)) {
            foreach (Product::query()->with('category')->active()->orderBy('sort_order')->get() as $product) {
                if (! $this->shouldReplace($product, 'image')) {
                    continue;
                }

                $category = mb_strtolower((string) $product->category?->name);
                $prompt = $product->name.($product->description ? ': '.$product->description : '').'. '
                    .(self::PRODUCT_PROMPTS[$category] ?? 'Producto de cafetería de especialidad servido con cuidado');

                $jobs[] = [
                    'target' => 'Producto: '.$product->name,
                    'prompt' => $prompt,
                    'directory' => 'products',
                    'orientation' => 'square',
                    'apply' => fn (string $path) => $product->update(['image' => $path, 'image_alt' => $product->name.' de MANINA']),
                ];
            }
        }

        if (in_array('espacio', $groups, true)) {
            $jobs = [...$jobs, ...$this->sectionJobs('space', 'image', 'Interior acogedor de una cafetería con madera clara, plantas y luz natural de ventana')];
            $jobs = [...$jobs, ...$this->sectionJobs('space', 'secondary_image', 'Detalle de una mesa de cafetería con taza de cerámica y flores secas')];
        }

        if (in_array('galeria', $groups, true)) {
            $amount = max(0, min(12, (int) $this->option('galeria')));
            $nextOrder = (int) GalleryImage::query()->max('sort_order') + 1;

            for ($index = 0; $index < $amount; $index++) {
                $prompt = self::GALLERY_PROMPTS[$index % count(self::GALLERY_PROMPTS)];
                $order = $nextOrder + $index;

                $jobs[] = [
                    'target' => 'Galería: foto '.($index + 1),
                    'prompt' => $prompt,
                    'directory' => 'gallery',
                    'orientation' => 'square',
                    'apply' => fn (string $path) => GalleryImage::query()->create([
                        'image' => $path,
                        'alt' => Str::before($prompt, ','),
                        'category' => 'Espacio',
                        'sort_order' => $order,
                    ]),
                ];
            }
        }

        return $jobs;
    }

    /**
     * @return list<array{target: string, prompt: string, directory: string, orientation: 'portrait', apply: callable(string): void}>
     */
    private function sectionJobs(string $key, string $attribute, string $prompt): array
    {
        $section = SiteSection::query()->where('key', $key)->first();

        if ($section === null || ! $this->shouldReplace($section, $attribute)) {
            return [];
        }

        return [[
            'target' => 'Sección '.$section->name.($attribute === 'secondary_image' ? ' (secundaria)' : ''),
            'prompt' => $prompt,
            'directory' => 'sections',
            'orientation' => 'portrait',
            'apply' => fn (string $path) => $section->update([$attribute => $path, $attribute.'_alt' => Str::before($prompt, ',')]),
        ]];
    }

    /**
     * Empty slots are always filled; existing images are replaced only with --reemplazar.
     */
    private function shouldReplace(Model $record, string $attribute): bool
    {
        return $this->option('reemplazar') || blank($record->getAttribute($attribute));
    }
}
