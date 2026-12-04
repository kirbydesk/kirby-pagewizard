import pwFieldToolbar from '@/components/field-toolbar.vue';

// The alignment of the field in the next column (media, buttons): this
// field stays invisible, its dropdown – the content fields' shared one, with
// Kirby's arrow – sits in the header of that next field.
export default {
	// (declared: Vue 3 would also pass a parent's @input on to the root
	// element as a DOM listener – the textarea's own input event then)
	emits: ['input'],
	components: { pwFieldToolbar },
	props: {
		value: String,
		align: { type: String, default: 'left' },
		alignOptions: { type: Array, default: () => ['left', 'center', 'right'] },
		alwaysVisible: { type: Boolean, default: false }
	},
	data() {
		return {
			current: this.value || this.align,
			container: null,
			_observer: null,
			_nextColumn: null,
		}
	},
	watch: {
		value(v) {
			this.current = v || this.align;
		}
	},
	mounted() {
		if (!this.value && this.current) {
			this.$emit('input', this.current);
		}
		this.$nextTick(() => {
			const wrapper = this.$el.closest('.k-column');
			if (wrapper) wrapper.style.display = 'none';

			const nextColumn = wrapper?.nextElementSibling;
			const header = nextColumn?.querySelector('.k-field-header');
			if (!header) return;

			// the shared dropdown (rendered here, see the template), moved into
			// the other field's header
			this.container = this.$refs.box;

			// Insert inside the same action group as the Add/options buttons
			const existingBtn = header.querySelector('.k-button');
			if (existingBtn && existingBtn.parentElement !== header) {
				existingBtn.parentElement.prepend(this.container);
			} else if (existingBtn) {
				header.insertBefore(this.container, existingBtn);
			} else {
				header.appendChild(this.container);
			}

			// Show button only when ≥1 item exists; observe for changes
			this._nextColumn = nextColumn;
			this.updateVisibility();
			this._observer = new MutationObserver(() => this.updateVisibility());
			this._observer.observe(nextColumn, { childList: true, subtree: true });
		});
	},
	methods: {
		updateVisibility() {
			if (!this.container || !this._nextColumn) return;
			if (this.alwaysVisible) {
				this.container.style.display = 'flex';
				return;
			}
			const hasItems = this._nextColumn.querySelector('.k-item, .k-block, .k-structure-item') !== null;
			this.container.style.display = hasItems ? 'flex' : 'none';
		},
		toolbarItems() {
			return [{ key: 'align', value: this.current || 'left', options: this.alignOptions }];
		},
		onToolbar(event) {
			this.select(event.value);
		},
		select(opt) {
			this.current = opt;
			this.$emit('input', opt);
		}
	},
	beforeDestroy() {
		if (this._observer) this._observer.disconnect();
		if (this.container) this.container.remove();
	},
	// (the dropdown here first – mounted() moves it into the next field's header)
	template: '<div style="display:none"><span ref="box" class="pw-align-btn" style="position:relative;display:flex;align-items:center;"><pw-field-toolbar :items="toolbarItems()" @input="onToolbar" /></span></div>'
};
