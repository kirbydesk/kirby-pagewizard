<?php

/**
 * The field types for Kirby 6, which only knows fields as classes (Kirby 5:
 * the arrays in extensions/fields.php). Loaded on Kirby 6 only – the
 * classes extend Kirby 6's own. Each one as its array: the same props, the
 * same values for the panel.
 */

use Kirby\Form\Field\DisplayField;
use Kirby\Form\Field\HeadlineField;
use Kirby\Form\Field\LineField;
use Kirby\Form\Field\RangeField;
use Kirby\Form\Field\TextField;
use Kirby\Form\Field\TogglesField;
use Kirby\Reflection\Attributes\Prop;

// a field's "unless" (the panel hides it while a field has the value; see
// index.js) – Kirby 6 passes on the props a field knows only
trait PwUnless
{
	#[Prop]
	protected array|null $unless = null;
}

// Kirby's toggles, with "unless"
class PwTogglesField extends TogglesField
{
	use PwUnless;
}

// the overlay's strength on an image: a range with a square in the block's
// overlay colour (shown by the Project Wizard)
class PwoverlayField extends RangeField
{
	#[Prop]
	protected string|null $block = null;

	// the colour's name in the block's values (cards: item-overlay)
	#[Prop]
	protected string $swatch = 'item-overlay';

	// the block's own colour field for the custom variant (cards: cardoverlaycolor)
	#[Prop]
	protected string|null $color = null;

	public function color(): string|null
	{
		return $this->color === null ? null : strtolower($this->color);
	}
}

// a choice that is never empty: without a value (blocks from before the
// field existed) its start value – shown, valid when required, saved with
// the next save
class PwchoiceField extends TogglesField
{
	use PwUnless;

	protected array|null $choiceValues = null;

	public function toFormValue(): mixed
	{
		$values = $this->choiceValues ??= array_map('strval', array_column($this->fieldOptions()->render(model: $this->model(), values: []), 'value'));
		foreach ([$this->value, $this->default()] as $value) {
			if ($value !== null && $value !== '' && in_array((string) $value, $values, true)) {
				return (string) $value;
			}
		}
		return '';
	}
}

// a heading with its toggles on the right (a column's vertical position)
class PwheadtogglesField extends TogglesField
{
	#[Prop]
	protected string|null $class = null;
}

// a heading over values per screen size, with the sizes as pills
class PwbreakpointsField extends HeadlineField
{
	use PwUnless;

	#[Prop]
	protected string $group = 'columns';

	// the help of each size (shown for the chosen pill instead of the
	// heading's own)
	public function props(): array
	{
		$helps = [];
		foreach (['sm', 'md', 'lg', 'xl'] as $bp) {
			$helps[$bp] = kirby()->kirbytext(\Kirby\Toolkit\I18n::translate('pw.headline.screen.' . $bp . '.help'));
		}
		return [...parent::props(), 'sizeHelps' => $helps];
	}
}

class PwheadlineField extends HeadlineField
{
	#[Prop]
	protected string|null $class = null;
}

class PwhtmlheadlineField extends DisplayField
{
}

class PwlineField extends LineField
{
	#[Prop]
	protected string|null $class = null;
}

class PwtextField extends TextField
{
	#[Prop] protected string|null $align = null;
	#[Prop] protected string|null $level = null;
	#[Prop] protected string|null $size = null;
	#[Prop] protected string|null $textbackground = null;
	#[Prop] protected string|null $blend = null;
	#[Prop] protected string|null $multiline = null;
	#[Prop] protected string|null $leadline = null;
	#[Prop] protected string|null $leadlinestyle = null;
	// (form and style a tagline saved before had – set for all taglines then)
	#[Prop] protected mixed $leadlineBefore = null;
	#[Prop] protected string|null $flourish = null;
	#[Prop] protected mixed $alignOptions = null;
	#[Prop] protected mixed $levelOptions = null;
	#[Prop] protected mixed $sizeOptions = null;
	#[Prop] protected mixed $textbackgroundOptions = null;
	#[Prop] protected mixed $blendOptions = null;
	#[Prop] protected mixed $multilineOptions = null;
	#[Prop] protected mixed $leadlineOptions = null;
	#[Prop] protected mixed $leadlinestyleOptions = null;
	#[Prop] protected mixed $flourishOptions = null;
}

class PweditorField extends TextField
{
	#[Prop] protected string|null $align = null;
	#[Prop] protected string|null $size = null;
	#[Prop] protected mixed $alignOptions = null;
	#[Prop] protected mixed $sizeOptions = null;
	#[Prop] protected string|null $defaultMode = null;
	#[Prop] protected string|null $fieldHelp = null;
	// the writer's own choice (Project Wizard › the block's settings)
	#[Prop] protected mixed $writerHeadings = null;
	#[Prop] protected mixed $writerMarks = null;
	#[Prop] protected mixed $writerModes = null;
	#[Prop] protected mixed $writerNodes = null;
	#[Prop] protected mixed $writerToolbar = null;
}

class PwalignField extends TextField
{
	use PwUnless;

	#[Prop] protected string|null $align = null;
	#[Prop] protected mixed $alignOptions = null;
	// (shown before the next field has an item, e.g. the media's alignment)
	#[Prop] protected bool $alwaysVisible = false;

	protected string $value = 'left';
}

class PwiconField extends TextField
{
}

class PwsharednameField extends TextField
{
}
