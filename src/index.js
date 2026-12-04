// Styles
import "./panel.css";

// Blocks
import pwFooter from "@/blocks/footer/index.vue";
import pwFooterItem from "@/blocks/footer/item.vue";
import pwshared from "@/blocks/shared/index.vue";

// Components
import pwButton from "@/components/button.vue";
import pwButtons from "@/components/buttons.vue";
import pwFieldToolbar from "@/components/field-toolbar.vue";
import pwOptionIcon from "@/components/option-icon.vue";

// Fields
import htmlheadline  from "@/fields/htmlheadline.js";
import pwtext        from "@/fields/pwtext.js";
import pweditor      from "@/fields/pweditor.js";
import pwalign       from "@/fields/pwalign.js";
import pwicon        from "@/fields/pwicon.js";
import pwsharedname  from "@/fields/pwsharedname.js";
import pwbreakpoints from "@/fields/pwbreakpoints.vue";
import pwheadtoggles from "@/fields/pwheadtoggles.vue";

// Views
import iconsView from "@/views/icons.vue";
import compat from './compat.js';

// Render
panel.plugin("kirbydesk/kirby-pagewizard", {
  // Vue 2's $set/$delete and hooks on Vue 3 (Kirby 6)
  use: [compat],
  created(app) {
    // a field's "unless" (beside Kirby's "when", which only knows "equals"):
    // hidden while a field has this value, or one of these – e.g.
    // unless: { mediaType: 'gallery' }; fields without it as before
    const field = app && app.$helper && app.$helper.field;
    if (field && !field.pwUnless) {
      const isVisible = field.isVisible;
      field.isVisible = function (definition, values) {
        // (the breakpoints' heading handles its own: it hides its rows too)
        if (definition && definition.unless && values && definition.type !== 'pwbreakpoints') {
          for (const key in definition.unless) {
            const value = values[key.toLowerCase()];
            const off = definition.unless[key];
            if (Array.isArray(off) ? off.includes(value) : value === off) return false;
          }
        }
        return isVisible.apply(this, arguments);
      };
      field.pwUnless = true;
    }

    if (!("BroadcastChannel" in window)) return;
    const bc = new BroadcastChannel(panel.urls.site);
    panel.events.on("model.update", () => {
      bc.postMessage("content/saved");
    });
  },
  blocks: {
		pwButton: pwButton,
		pwButtons: pwButtons,
		pwFooter: pwFooter,
		pwFooterItem: pwFooterItem,
		pwshared: pwshared
	},
	fields: {
		// the pages' blocks field: Kirby's own (the Project Wizard adds to it)
		pwblocks: { extends: 'k-blocks-field' },
		// a choice with its start value when empty (pwchoice in fields.php)
		pwchoice: { extends: 'k-toggles-field' },
		htmlheadline,
		pwtext,
		pweditor,
		pwalign,
		pwicon,
		pwsharedname,
		pwbreakpoints,
		pwheadtoggles,
	},
	components: {
		'pw-icons-view': iconsView,
		// the dropdowns of a content field (also used by the Project Wizard)
		'pw-field-toolbar': pwFieldToolbar,
		// an option of a content field as icon or text (also used by the Project Wizard)
		'pw-option-icon': pwOptionIcon,
	},
	icons: {
		"pw-level-div": '<path d="M13 6V21H11V6H5V4H19V6H13Z"/>',
		"align-left": '<path transform="rotate(-90 12 12)" d="M3 3H21V5H3V3ZM8 11V21H6V11H3L7 7L11 11H8ZM18 11V21H16V11H13L17 7L21 11H18Z"/>',
		"align-right": '<path transform="rotate(90 12 12)" d="M3 3H21V5H3V3ZM8 11V21H6V11H3L7 7L11 11H8ZM18 11V21H16V11H13L17 7L21 11H18Z"/>',
		"cardlets": '<path d="M3 4C3 3.44772 3.44772 3 4 3H10C10.5523 3 11 3.44772 11 4V10C11 10.5523 10.5523 11 10 11H4C3.44772 11 3 10.5523 3 10V4ZM3 14C3 13.4477 3.44772 13 4 13H10C10.5523 13 11 13.4477 11 14V20C11 20.5523 10.5523 21 10 21H4C3.44772 21 3 20.5523 3 20V14ZM13 4C13 3.44772 13.4477 3 14 3H20C20.5523 3 21 3.44772 21 4V10C21 10.5523 20.5523 11 20 11H14C13.4477 11 13 10.5523 13 10V4ZM13 14C13 13.4477 13.4477 13 14 13H20C20.5523 13 21 13.4477 21 14V20C21 20.5523 20.5523 21 20 21H14C13.4477 21 13 20.5523 13 20V14ZM15 5V9H19V5H15ZM15 15V19H19V15H15ZM5 5V9H9V5H5ZM5 15V19H9V15H5Z"/>',
		"customradius": '<path d="M8 3V5H4V9H2V3H8ZM2 21V15H4V19H8V21H2ZM22 21H16V19H20V15H22V21ZM22 9H20V5H16V3H22V9Z"/>',
		"definitionlist": '<path d="M8 4H21V6H8V4ZM3 3.5H6V6.5H3V3.5ZM3 10.5H6V13.5H3V10.5ZM3 17.5H6V20.5H3V17.5ZM8 11H21V13H8V11ZM8 18H21V20H8V18Z"/>',
		"editor-mode": '<path d="M16.7574 2.99678L14.7574 4.99678H5V18.9968H19V9.23943L21 7.23943V19.9968C21 20.5491 20.5523 20.9968 20 20.9968H4C3.44772 20.9968 3 20.5491 3 19.9968V3.99678C3 3.4445 3.44772 2.99678 4 2.99678H16.7574ZM20.4853 2.09729L21.8995 3.5115L12.7071 12.7039L11.2954 12.7064L11.2929 11.2897L20.4853 2.09729Z"/>',
		"expand-left": '<path d="M10.071 4.92896L11.4852 6.34317L6.82834 11L16.0002 11.0002L16.0002 13.0002L6.82839 13L11.4852 17.6569L10.071 19.0711L2.99994 12L10.071 4.92896ZM18.0001 19V4.99997H20.0001V19H18.0001Z"/>',
		"expand-left-right": '<path d="M7.44975 7.05029L2.5 12L7.44727 16.9473L8.86148 15.5331L6.32843 13H17.6708L15.1358 15.535L16.55 16.9493L21.5 11.9996L16.5503 7.0498L15.136 8.46402L17.6721 11H6.32843L8.86396 8.46451L7.44975 7.05029Z"/>',
		"expand-right": '<path d="M17.1717 11L12.5148 6.34317L13.929 4.92896L21.0001 12L13.929 19.0711L12.5148 17.6569L17.1716 13L7.9998 13.0002L7.99978 11.0002L17.1717 11ZM3.99985 19L3.99985 4.99997H5.99985V19H3.99985Z"/>',
		"expand-width": '<path d="M2 6L2 18H4L4 6H2ZM9.44975 7.05025L4.5 12L9.44727 16.9473L9.44826 13H14.5501L14.55 16.9492L19.5 11.9995L14.5503 7.04976L14.5502 11H9.44876L9.44975 7.05025ZM20 6H22V18H20V6Z"/>',
		"faq": '<path d="M5.45455 15L1 18.5V3C1 2.44772 1.44772 2 2 2H17C17.5523 2 18 2.44772 18 3V15H5.45455ZM4.76282 13H16V4H3V14.3851L4.76282 13ZM8 17H18.2372L20 18.3851V8H21C21.5523 8 22 8.44772 22 9V22.5L17.5455 19H9C8.44772 19 8 18.5523 8 18V17Z"/>',
		"featurelist": '<path d="M13 4H21V6H13V4ZM13 11H21V13H13V11ZM13 18H21V20H13V18ZM6.5 19C5.39543 19 4.5 18.1046 4.5 17C4.5 15.8954 5.39543 15 6.5 15C7.60457 15 8.5 15.8954 8.5 17C8.5 18.1046 7.60457 19 6.5 19ZM6.5 21C8.70914 21 10.5 19.2091 10.5 17C10.5 14.7909 8.70914 13 6.5 13C4.29086 13 2.5 14.7909 2.5 17C2.5 19.2091 4.29086 21 6.5 21ZM5 6V9H8V6H5ZM3 4H10V11H3V4Z"/>',
		"item": '<path d="M4 3H20C20.5523 3 21 3.44772 21 4V20C21 20.5523 20.5523 21 20 21H4C3.44772 21 3 20.5523 3 20V4C3 3.44772 3.44772 3 4 3ZM5 5V19H19V5H5ZM11.0026 16L6.75999 11.7574L8.17421 10.3431L11.0026 13.1716L16.6595 7.51472L18.0737 8.92893L11.0026 16Z"/>',
		"legal": '<path d="M12.9985 2L12.9979 3.278L17.9985 4.94591L21.631 3.73509L22.2634 5.63246L19.2319 6.643L22.3272 15.1549C21.2353 16.2921 19.6996 17 17.9985 17C16.2975 17 14.7618 16.2921 13.6699 15.1549L16.7639 6.643L12.9979 5.387V19H16.9985V21H6.99854V19H10.9979V5.387L7.23192 6.643L10.3272 15.1549C9.23528 16.2921 7.69957 17 5.99854 17C4.2975 17 2.76179 16.2921 1.66992 15.1549L4.76392 6.643L1.73363 5.63246L2.36608 3.73509L5.99854 4.94591L10.9979 3.278L10.9985 2H12.9985ZM17.9985 9.10267L16.04 14.4892C16.628 14.8201 17.2979 15 17.9985 15C18.6992 15 19.3691 14.8201 19.957 14.4892L17.9985 9.10267ZM5.99854 9.10267L4.04004 14.4892C4.62795 14.8201 5.29792 15 5.99854 15C6.69916 15 7.36912 14.8201 7.95703 14.4892L5.99854 9.10267Z"/>',
		"shared-block": '<path d="M12 2.58582L18.2071 8.79292L16.7929 10.2071L13 6.41424V16H11V6.41424L7.20711 10.2071L5.79289 8.79292L12 2.58582ZM3 18V14H5V18C5 18.5523 5.44772 19 6 19H18C18.5523 19 19 18.5523 19 18V14H21V18C21 19.6569 19.6569 21 18 21H6C4.34315 21 3 19.6569 3 18Z"/>',
		"textsize-large": '<path d="M11 11V5H13V11H19V13H13V19H11V13H5V11H11Z"/>',
		"textsize-normal": '<path d="M10 6V21H8V6H2V4H16V6H10ZM18 14V21H16V14H13V12H21V14H18Z"/>',
		"textsize-xlarge": '<path d="M13.0001 10.9999L22.0002 10.9997L22.0002 12.9997L13.0001 12.9999L13.0001 21.9998L11.0001 21.9998L11.0001 12.9999L2.00004 13.0001L2 11.0001L11.0001 10.9999L11 2.00025L13 2.00024L13.0001 10.9999Z"/>',
		"pw-deco-none":       '<line x1="6" y1="12" x2="18" y2="12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
		"pw-deco-underline":  '<path d="M5 4v8a7 7 0 0 0 14 0V4M5 20h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>',
		"pw-deco-arrow":      '<path d="M5 12h14M13 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		"pw-deco-long-arrow": '<path d="M2 12h19m-5-5l5 5-5 5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		"pw-deco-chevron":    '<polyline points="9 6 15 12 9 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>',
		"pw-deco-caret":      '<path d="M8 5l8 7-8 7z" fill="currentColor"/>'
	}
});