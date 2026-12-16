<?php

declare(strict_types=1);

namespace Yard\Nutshell\View;

use Illuminate\Support\Arr;
use Illuminate\View\Compilers\BladeCompiler;
use Roots\Acorn\View\Composer;
use Roots\Acorn\View\ViewServiceProvider as ViewViewServiceProvider;

class ViewServiceProvider extends ViewViewServiceProvider
{
	/**
	 * Blade's built-in @class / @style directives echo their result unescaped
	 * (BladeCompiler::compileClass -> `<?php echo Arr::toCssClasses(...) ?>`),
	 * so a block attribute passed into them can break out of the class/style
	 * attribute. Override both to escape, for every theme built on nutshell.
	 *
	 * @var array<string, string> directive name => Arr helper method
	 */
	private const ESCAPED_CSS_DIRECTIVES = [
		'class' => 'toCssClasses',
		'style' => 'toCssStyles',
	];

	public function boot()
	{
		self::overrideCssDirectives($this->app->make('blade.compiler'));

		parent::boot();
	}

	/**
	 * Register escaping @class / @style directives on the given compiler.
	 * Public and static so it is testable without booting the container.
	 */
	public static function overrideCssDirectives(BladeCompiler $blade): void
	{
		foreach (self::ESCAPED_CSS_DIRECTIVES as $directive => $method) {
			$blade->directive($directive, static function (string $expression) use ($directive, $method): string {
				$expression = '' === $expression ? '[]' : $expression;

				return sprintf(
					'%s="<?php echo e(\Illuminate\Support\Arr::%s(%s), false); ?>"',
					$directive,
					$method,
					$expression
				);
			});
		}
	}

	public function attachComposers()
	{
		/** @var array<Composer> */
		$composers = $this->app->get('config')->get('view.composers', []);

		if (Arr::isAssoc($composers)) {
			foreach ($composers as $composer) {
				// @phpstan-ignore method.notFound
				$this->view()->composer($composer::views(), $composer);
			}
		}
	}
}
