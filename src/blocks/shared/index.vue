<template>
	<div class="pwPreview" data-kirbyblock="shared" @dblclick="open">
		<!-- nothing chosen (or the shared block is gone): shown in grey, so it
		     is seen and can be chosen or removed -->
		<div class="shared" :class="{ 'is-empty': isEmpty }">
			<div class="name">
				<k-icon v-if="isEmpty || icon" :type="isEmpty ? 'shared-block' : icon" />
				<span class="blockname">{{ isEmpty ? $t('pw.block.shared.name') : blockName }}</span>
			</div>
			<span>|</span>
			<em class="sharedname">{{ isEmpty ? $t('pw.block.shared.empty') : label }}</em>
		</div>
	</div>
</template>

<script>
export default {
	data() {
		return { sharedItems: [], loaded: false }
	},
	computed: {
		item() {
			return this.sharedItems.find(i => i.value === this.content.sharedid) || null;
		},
		// (only once the shared blocks are known: no grey flash while loading)
		isEmpty() {
			return !this.content.sharedid || (this.loaded && !this.item);
		},
		label() {
			const item = this.sharedItems.find(i => i.value === this.content.sharedid);
			return item?.label || this.content.sharedid || '';
		},
		icon() {
			const item = this.sharedItems.find(i => i.value === this.content.sharedid);
			return item?.icon || null;
		},
		blockName() {
			const item = this.sharedItems.find(i => i.value === this.content.sharedid);
			return item?.name || '';
		}
	},
	async created() {
		try {
			const r = await this.$api.get('pagewizard/shared');
			this.sharedItems = Array.isArray(r) ? r : [];
		} catch(e) {
			this.sharedItems = [];
		}
		this.loaded = true;
	}
}
</script>
<style scoped>
div.shared {
	display: flex;
	align-items: center;
	gap: var(--spacing-2);
	color: white;
	padding: var(--spacing-4) var(--spacing-5);
	border-radius: var(--rounded-md);
	background-color: color-mix(in srgb, var(--color-blue-600) 85%, transparent);

	div.name {
		display: flex;
		align-items: center;
		gap: .15rem;
	}
	.sharedname {
		opacity: .7;
	}
	&.is-empty {
		color: var(--color-text-dimmed);
		background-color: var(--color-gray-200);
	}
}
</style>
