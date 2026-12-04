<?php

/**
 * The blocks field of the pages and the shared blocks (field type
 * "pwblocks"): Kirby's blocks field as it is – its own type, so the panel
 * can add to it (the Project Wizard: the device of the block previews next
 * to "Add") without touching Kirby's own blocks field, which the nested
 * blocks (steps, buttons, cards …) keep using.
 */
class PwblocksField extends \Kirby\Form\Field\BlocksField
{
	/**
	 * A media block saved before its corners had their own fields
	 * (mediaRadiusTopLeft …): those take the corners it had (radiusTopLeft …,
	 * since then the block's corners in the tab "Layout"). So it shows and
	 * saves as before; Kirby 5 and 6 (the same method in both).
	 */
	public function blocksToValues(array $blocks, string $to = 'toFormValues'): array
	{
		foreach ($blocks as $i => $block) {
			if (($block['type'] ?? null) !== 'pwmedia' || !is_array($block['content'] ?? null)) continue;
			$content = array_change_key_case($block['content'], CASE_LOWER);
			foreach (['topleft', 'topright', 'bottomleft', 'bottomright'] as $corner) {
				if (!array_key_exists('mediaradius' . $corner, $content) && array_key_exists('radius' . $corner, $content)) {
					$blocks[$i]['content']['mediaradius' . $corner] = $content['radius' . $corner];
				}
			}
		}
		return parent::blocksToValues($blocks, $to);
	}
}
