/* Hoverbuy sticky add-to-cart bar: its button proxies the page's real add-to-cart form. */
( () => {
	'use strict';
	const cfg = window.hoverbuyBar;
	const bar = document.getElementById( 'hoverbuy-bar' );
	if ( ! cfg || ! bar ) {
		return;
	}
	const find = ( root, selector, fallback ) => {
		try {
			return root.querySelector( selector ) || ( fallback && root.querySelector( fallback ) );
		} catch ( e ) {
			return fallback && root.querySelector( fallback );
		}
	};
	const part = ( name ) => bar.querySelector( '[data-hoverbuy-part="' + name + '"]' );
	const fire = ( el, type ) => el.dispatchEvent( new Event( type, { bubbles: true } ) );

	const all = ( selector, fallback ) => {
		let list = [];
		try {
			list = [ ...document.querySelectorAll( selector ) ];
		} catch ( e ) {}
		return list.length || ! fallback ? list : [ ...document.querySelectorAll( fallback ) ];
	};
	const inFixed = ( el ) => {
		for ( ; el && el !== document.body; el = el.parentElement ) {
			if ( 'fixed' === getComputedStyle( el ).position ) {
				return true;
			}
		}
		return false;
	};
	// The product's own form: WooCommerce's form.cart, or the Add to Cart with Options block's form, which has no
	// cart class in its default mode. A theme's floating add-to-cart bar can hold an earlier form.cart (OceanWP).
	const forms = all( cfg.formSelector, 'form.cart, form.wc-block-add-to-cart-with-options' );
	const form = forms.find( ( f ) => ! inFixed( f ) && find( f, cfg.buttonSelector, '.single_add_to_cart_button' ) ) || forms[ 0 ];
	const real = form && find( form, cfg.buttonSelector, '.single_add_to_cart_button' );
	if ( ! cfg.preview && ! real ) {
		return; // No real form and button to proxy.
	}
	// The Add to Cart with Options block keeps its state in the Interactivity API and sends its own Store API request.
	const block = !! form && form.classList.contains( 'wc-block-add-to-cart-with-options' );
	const later = ( fn ) => requestAnimationFrame( () => setTimeout( fn, 0 ) ); // After the block has re-rendered.
	if ( bar.parentNode !== document.body ) {
		document.body.appendChild( bar ); // Transformed ancestors would break position: fixed.
	}

	const btn = bar.querySelector( '.hoverbuy-bar__button' );
	const buy = bar.querySelector( '[data-hoverbuy-buy-now]' );
	const note = bar.querySelector( '.hoverbuy-bar__status' );
	const price = part( 'price' );
	const stock = part( 'stock' );
	const base = { price: price && price.innerHTML, stock: stock && stock.innerHTML };
	const formQty = form && form.querySelector( 'input[name="quantity"]' );
	let qty = bar.querySelector( '.hoverbuy-bar__qty-input' );
	let state = bar.getAttribute( 'data-hoverbuy-state' ) || 'ready';
	let pending = false; // A bar click whose block add has not reported back yet.
	let buying = false; // That click was Buy now: the add that reports back next opens checkout.

	const showBuy = () => {
		if ( buy ) {
			buy.hidden = ! cfg.buyNow || 'choose' === state;
		}
	};
	const setState = ( next ) => {
		state = next;
		bar.setAttribute( 'data-hoverbuy-state', next );
		btn.textContent = 'choose' === next ? cfg.i18n.choose : cfg.i18n.add;
		showBuy();
	};
	bar.hoverbuyShowBuy = showBuy; // The preview calls it after changing cfg.buyNow.
	// After an add that Buy now started: checkout, unless a hoverbuy_buy_now_go listener cancels the navigation.
	const checkout = () => {
		if ( ! buying ) {
			return;
		}
		buying = false;
		const go = new CustomEvent( 'hoverbuy_buy_now_go', { bubbles: true, cancelable: true, detail: { productId: cfg.productId, url: cfg.checkoutUrl } } );
		if ( bar.dispatchEvent( go ) ) {
			location.assign( cfg.checkoutUrl );
		}
	};
	const make = ( tag, props ) => Object.assign( document.createElement( tag ), props );
	const paint = ( p, st ) => {
		if ( price ) {
			price.innerHTML = p;
		}
		if ( stock ) {
			stock.innerHTML = st;
		}
	};
	const setNote = ( text ) => {
		if ( note ) {
			note.textContent = '';
			if ( text ) {
				note.append( text + ' ', make( 'a', { href: cfg.cartUrl, textContent: cfg.i18n.viewCart } ) );
			}
		}
	};

	// Quantity: the bar's box and the form's box mirror each other.
	if ( qty && ( ! formQty || 'hidden' === formQty.type ) ) {
		part( 'quantity' ).remove();
		qty = null;
	}
	const pull = () => {
		if ( qty && qty.value !== formQty.value ) {
			qty.value = formQty.value;
		}
	};
	if ( qty ) {
		[ 'min', 'max', 'step' ].forEach( ( a ) => formQty.hasAttribute( a ) && qty.setAttribute( a, formQty.getAttribute( a ) ) );
		pull();
		qty.addEventListener( 'input', () => {
			formQty.value = qty.value;
			fire( formQty, 'input' );
			fire( formQty, 'change' );
			if ( block ) {
				formQty.dispatchEvent( new Event( 'blur' ) ); // The block reads its quantity box on blur only.
			}
		} );
		formQty.addEventListener( 'input', pull );
		formQty.addEventListener( 'change', pull );
		if ( block ) {
			form.addEventListener( 'click', () => later( pull ) ); // Its +/- buttons set the box's value without an event.
		}
	}

	// The block's variable products: no jQuery variation events. Before WooCommerce 11.0.1 the form carries is-invalid
	// until the choice is a purchasable variation. From 11.0.1 that class no longer appears before a failed add, so each
	// attribute's hidden attribute_* input (bound to the chosen value, for chips and dropdowns alike) must be filled
	// too. The template's Product Price and Product Stock blocks re-render for the chosen variation.
	if ( block && 'choose' === state ) {
		const attrs = [ ...form.querySelectorAll( 'input[type="hidden"][name^="attribute_"]' ) ];
		const own = ( selector ) => all( selector ).find( ( el ) => ! el.closest( '.wp-block-woocommerce-product-template' ) );
		const priceBlock = own( '.wp-block-woocommerce-product-price[data-wp-interactive]' );
		const stockBlock = own( '.wp-block-woocommerce-product-stock-indicator[data-wp-interactive]' );
		const follow = () => {
			const ok = ! form.classList.contains( 'is-invalid' ) && attrs.every( ( input ) => '' !== input.value );
			const amount = priceBlock && ( priceBlock.querySelector( '.wc-block-components-product-price' ) || priceBlock );
			const text = ok && stockBlock ? stockBlock.textContent.trim() : '';
			paint( ok && amount ? amount.innerHTML : base.price, ok ? '' : base.stock );
			if ( text && stock ) {
				const level = /wc-block-components-product-stock-indicator--([\w-]+)/.exec( stockBlock.className );
				stock.append( make( 'p', { className: 'stock ' + ( level ? level[ 1 ] : 'in-stock' ), textContent: text } ) );
			}
			setState( ok ? 'ready' : 'choose' );
		};
		const mo = new MutationObserver( follow );
		// The value binding sets a property, which no observer sees: also watch the chips' aria-checked and
		// re-check after a dropdown change.
		mo.observe( form, { attributes: true, subtree: true, attributeFilter: [ 'class', 'aria-checked', 'value' ] } );
		form.addEventListener( 'change', () => later( follow ) );
		[ priceBlock, stockBlock ].forEach( ( el ) => el && mo.observe( el, { attributes: true, childList: true, characterData: true, subtree: true } ) );
		follow();
	}

	// WooCommerce's jQuery events: variations (swatch plugins too) and AJAX add to cart.
	if ( typeof jQuery !== 'undefined' && form ) {
		const $form = jQuery( form );
		$form.on( 'found_variation', ( e, v ) => {
			paint( v.price_html || base.price, v.availability_html || '' );
			if ( qty ) {
				qty.min = v.min_qty || 1;
				qty.max = v.max_qty || '';
			}
			setState( v.is_purchasable && v.is_in_stock ? 'ready' : 'choose' );
		} );
		$form.on( 'reset_data', () => {
			paint( base.price, base.stock );
			setState( 'choose' );
		} );
		if ( qty ) {
			jQuery( formQty ).on( 'change input', pull ); // Theme +/- buttons fire jQuery events only.
		}
		jQuery( document.body ).on( 'adding_to_cart', () => setNote( '' ) );
		jQuery( document.body ).on( 'added_to_cart', () => {
			setNote( cfg.i18n.added );
			checkout();
		} );
	}
	// Block adds go through the Store API and report with this event instead. It also fires for other Store API
	// changes (a quantity edited in the Mini-Cart), so only an add the bar started counts.
	document.body.addEventListener( 'wc-blocks_added_to_cart', () => {
		if ( pending ) {
			pending = false;
			setNote( cfg.i18n.added );
			checkout();
		}
	} );
	// A failed add reports nothing. Once the shopper turns to anything outside the bar (the Mini-Cart, the
	// product form), a later cart event is not that Buy now's add.
	[ 'pointerdown', 'keydown' ].forEach( ( type ) =>
		document.addEventListener(
			type,
			( e ) => {
				if ( ! bar.contains( e.target ) ) {
					buying = false;
				}
			},
			true
		)
	);

	const press = ( buyNow ) => {
		bar.dispatchEvent( new CustomEvent( 'hoverbuy_bar_clicked', { bubbles: true, detail: { productId: cfg.productId, state, buyNow } } ) );
		buying = false; // Every click starts over: an earlier Buy now that never reported back is forgotten.
		if ( ! real ) {
			return;
		}
		if ( 'choose' === state ) {
			const reduce = matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
			form.scrollIntoView( { behavior: reduce ? 'auto' : 'smooth', block: 'center' } );
			// The first visible option control: the select, or a swatch plugin's focusable item when it hides the select.
			const control = [
				...form.querySelectorAll(
					'.variations select, .variations input:not([type="hidden"]), .variations button, .variations [tabindex]:not([tabindex="-1"]), ' +
						'.wp-block-woocommerce-add-to-cart-with-options-variation-selector select, .wp-block-woocommerce-add-to-cart-with-options-variation-selector button, select'
				),
			].find( ( el ) => el.getClientRects().length && ! el.disabled );
			if ( control ) {
				control.focus( { preventScroll: true } );
			}
			return;
		}
		setNote( '' );
		pending = block;
		buying = buyNow;
		// The flags ride along only on POST forms: an external product's GET form leads to another site, where
		// an extra query argument could break a signed affiliate link. hoverbuy_buy_now makes the server send a
		// successful classic add to checkout.
		const flags = [];
		if ( 'post' === form.method ) {
			flags.push( form.appendChild( make( 'input', { type: 'hidden', name: 'hoverbuy_source', value: '1' } ) ) );
			if ( buyNow ) {
				flags.push( form.appendChild( make( 'input', { type: 'hidden', name: 'hoverbuy_buy_now', value: '1' } ) ) );
			}
		}
		// A click on the real button: click handlers (themes, side carts) run first, then the form's own
		// submit with that button, so every add takes the path the product's own button takes.
		real.click();
		flags.forEach( ( f ) => f.remove() );
	};
	btn.addEventListener( 'click', () => press( false ) );
	if ( buy ) {
		buy.addEventListener( 'click', () => press( true ) );
	}
	showBuy();

	// When to show.
	const io = 'IntersectionObserver' in window && 'button' === cfg.trigger && real;
	let shown = false;
	let past = false;
	let up = false;
	let lastY = window.scrollY;
	let spacer = null;
	let ticking = false;

	const html = document.documentElement;
	const lock = /^(hidden|clip)$/;
	const locked = ( el ) => lock.test( el.style.overflow ) || lock.test( el.style.overflowY );
	// A drawer marks the page with a class, or only locks its scrolling inline, as WooCommerce 11's Mini-Cart does.
	const drawerOpen = () =>
		cfg.drawerClasses.some( ( c ) => html.classList.contains( c ) || document.body.classList.contains( c ) ) ||
		( !! cfg.hideWithDrawers && ( locked( html ) || locked( document.body ) ) );
	const deviceOn = () => {
		const w = innerWidth;
		return !! cfg.devices[ w < 768 ? 'mobile' : w <= 1024 ? 'tablet' : 'desktop' ];
	};
	// Focus from the keyboard (or typing in the quantity box), not the focus a mouse click leaves on the button.
	const keyboardFocus = () => {
		const el = document.activeElement;
		if ( ! el || ! bar.contains( el ) ) {
			return false;
		}
		try {
			return el.matches( ':focus-visible' );
		} catch ( e ) {
			return true;
		}
	};
	const pinned = ( el ) => /^(fixed|sticky)$/.test( getComputedStyle( el ).position );
	// Offset past the admin bar and a full-width fixed header (top) or bottom nav.
	const edge = ( top ) => {
		const admin = document.getElementById( 'wpadminbar' );
		const start = top && admin && 'fixed' === getComputedStyle( admin ).position ? admin.offsetHeight : 0;
		const h = innerHeight;
		let el = top && cfg.headerSelector && find( document, cfg.headerSelector );
		if ( el ) {
			return pinned( el ) ? Math.max( start, el.getBoundingClientRect().bottom ) : start;
		}
		bar.style.pointerEvents = 'none';
		el = document.elementFromPoint( innerWidth / 2, top ? start + 1 : h - 2 );
		bar.style.pointerEvents = '';
		for ( ; el && el !== document.body && el !== html; el = el.parentElement ) {
			const r = el.getBoundingClientRect();
			if ( pinned( el ) && r.width >= innerWidth * 0.6 && r.height < h * 0.4 ) {
				return top ? Math.max( start, r.bottom ) : Math.max( 0, h - r.top );
			}
		}
		return start;
	};
	const place = () => {
		const top = 'top' === cfg.position;
		const d = Math.round( edge( top ) ) + 'px';
		bar.style.top = top ? d : '';
		bar.style.bottom = top ? '' : d;
		if ( ! spacer ) {
			spacer = document.body.appendChild( make( 'div', { className: 'hoverbuy-bar-spacer' } ) );
		}
		spacer.style.height = top ? '0' : bar.offsetHeight + 'px'; // Footer can scroll clear.
	};
	const watched = () => ( real.offsetParent ? real : form );
	const update = () => {
		const y = window.scrollY;
		if ( Math.abs( y - lastY ) > 4 ) {
			up = y < lastY;
			lastY = y;
		}
		if ( io ) {
			// The observer only reports crossings: a jump from below the button to past it (a fling, an
			// in-page link) crosses nothing, so read the position on every update too.
			past = watched().getBoundingClientRect().bottom < 0;
		}
		let show = cfg.preview || ( io ? past : y > cfg.offset );
		if ( ! cfg.preview && ( ( cfg.hideOnScrollUp && up ) || ! deviceOn() ) ) {
			show = false;
		}
		show = show || keyboardFocus(); // Never slide away from under keyboard focus.
		if ( ! cfg.preview && drawerOpen() ) {
			show = false; // An open cart drawer always wins, even right after a click on the bar's button.
		}
		if ( show ) {
			place();
		}
		if ( show !== shown ) {
			shown = show;
			bar.classList.toggle( 'hoverbuy-bar--visible', show );
		}
	};
	const schedule = () => {
		if ( ! ticking ) {
			ticking = true;
			requestAnimationFrame( () => {
				ticking = false;
				update();
			} );
		}
	};

	if ( io ) {
		// Crossings without a scroll (content above the button opening or closing) re-check too.
		new IntersectionObserver( schedule ).observe( watched() );
	}
	window.addEventListener( 'scroll', schedule, { passive: true } );
	window.addEventListener( 'resize', schedule );
	bar.addEventListener( 'focusout', schedule );
	if ( cfg.hideWithDrawers || cfg.drawerClasses.length ) {
		const mo = new MutationObserver( schedule );
		[ html, document.body ].forEach( ( n ) => mo.observe( n, { attributes: true, attributeFilter: [ 'class', 'style' ] } ) );
	}
	update();
} )();
