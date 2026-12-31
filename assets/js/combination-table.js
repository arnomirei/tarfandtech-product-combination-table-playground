/**
 * Frontend interactions for the WooCommerce combination table.
 *
 * @package TarfandTech\ProductCombinationTable
 */

(function () {
	'use strict';

	function formatPrice(value) {
		var settings = window.ttpctPriceFormat || {};
		var decimals = Number( settings.decimals || 0 );
		var number   = Number( value || 0 ).toFixed( decimals );
		var parts    = number.split( '.' );
		var thousandSeparator = typeof settings.thousandSeparator === 'string' ? settings.thousandSeparator : ',';
		var decimalSeparator  = typeof settings.decimalSeparator === 'string' ? settings.decimalSeparator : '.';
		if ( thousandSeparator ) {
			parts[0] = parts[0].replace( /\B(?=(\d{3})+(?!\d))/g, thousandSeparator );
		}
		number = parts.join( decimalSeparator );
		return number;
	}

	function quantityValidationMessage(input) {
		var wrapper = input.closest('[data-ttpct]');
		var value = input.value.trim();
		if ('' === value) { return ''; }
		var quantity = Number(value);
		if ( ! Number.isFinite(quantity) || quantity < 0 ) { return (wrapper && wrapper.getAttribute('data-quantity-invalid-message')) || (window.ttpctOrder && window.ttpctOrder.quantityInvalid) || 'Please enter a valid quantity.'; }
		if ( 0 === quantity ) { return ''; }
		if ( ! Number.isInteger(quantity) ) { return (wrapper && wrapper.getAttribute('data-quantity-whole-message')) || (window.ttpctOrder && window.ttpctOrder.quantityWhole) || 'Please enter a whole number.'; }
		var minimum = Number(input.getAttribute('data-min-purchase') || 1);
		var maximum = Number(input.getAttribute('data-max-purchase') || -1);
		var step = Number(input.getAttribute('data-quantity-step') || 1);
		if ( quantity < minimum ) { return ((wrapper && wrapper.getAttribute('data-quantity-min-message')) || 'Minimum order quantity is %s.').replace('%s', String(minimum)); }
		if ( maximum > 0 && quantity > maximum ) { return ((wrapper && wrapper.getAttribute('data-quantity-max-message')) || 'Maximum order quantity is %s.').replace('%s', String(maximum)); }
		if ( step > 0 && Math.abs(((quantity - minimum) / step) - Math.round((quantity - minimum) / step)) > 0.000001 ) { return ((wrapper && wrapper.getAttribute('data-quantity-step-message')) || 'Quantity must follow increments of %s.').replace('%s', String(step)); }
		return '';
	}
	function validateQuantityInput(input) {
		var message = quantityValidationMessage(input);
		input.setCustomValidity(message);
		input.setAttribute('aria-invalid', message ? 'true' : 'false');
		var row = input.closest('[data-ttpct-row]');
		var error = row ? row.querySelector('[data-ttpct-quantity-error]') : input.parentNode.querySelector('[data-ttpct-quantity-error]');
		if (error) { error.textContent = message; error.hidden = ! message; }
		return ! message;
	}
	function hasInvalidQuantityInputs(wrapper) {
		if ( ! wrapper ) { return false; }
		var invalid = false;
		wrapper.querySelectorAll('[data-ttpct-quantity], [data-ttpct-advanced-quantity]').forEach(function(input) {
			if ( ! validateQuantityInput(input) ) { invalid = true; }
		});
		return invalid;
	}
	function updatePanel(panel) {
		var totalQuantity = 0;
		var grandTotal    = 0;
		panel.querySelectorAll( '[data-ttpct-row]' ).forEach(
			function (row) {
				var input = row.querySelector( '[data-ttpct-quantity]' );
				if ( ! input) {
					return; }
				var quantity = Number( input.value );
				if ( ! Number.isFinite(quantity) || quantity < 0 ) { quantity = 0; }
				var lineTotal  = quantity * Number( row.getAttribute( 'data-price' ) || 0 );
				totalQuantity += quantity;
				grandTotal    += lineTotal;
				var output     = row.querySelector( '[data-ttpct-line-total]' );
				if (output) {
					output.textContent = formatPrice( lineTotal ); }
			}
		);
		var quantityOutput = panel.querySelector( '[data-ttpct-total-quantity]' );
		var totalOutput    = panel.querySelector( '[data-ttpct-grand-total]' );
		if (quantityOutput) {
			quantityOutput.textContent = String( totalQuantity ); }
		if (totalOutput) {
			totalOutput.textContent = formatPrice( grandTotal ); }
	}

	function applyTools(panel) {
		var wrapper = panel.closest( '[data-ttpct]' );
		var query   = panel.querySelector( '[data-ttpct-search]' );
		var filter  = panel.querySelector( '[data-ttpct-filter]' );
		var sort    = panel.querySelector( '[data-ttpct-sort]' );
		var rows    = Array.prototype.slice.call( panel.querySelectorAll( '[data-ttpct-row]' ) );
		var q       = query ? query.value.toLocaleLowerCase() : '';
		var f       = filter ? filter.value : 'all';
		rows.forEach(
			function (row) {
				var nameMatch = ! q || (row.getAttribute( 'data-name' ) || '').toLocaleLowerCase().indexOf( q ) !== -1;
				var kind      = row.getAttribute( 'data-kind' ) || 'instock';
				row.setAttribute( 'data-ttpct-match', nameMatch && (f === 'all' || f === kind) ? '1' : '0' );
			}
		);
		if (sort) {
			panel.querySelectorAll( '.ttpct__table tbody' ).forEach(
				function (tbody) {
					var list = Array.prototype.slice.call( tbody.querySelectorAll( '[data-ttpct-row]' ) );
					list.sort(
						function (a, b) {
							if (sort.value === 'default') {
								return Number( a.getAttribute( 'data-order' ) || 0 ) - Number( b.getAttribute( 'data-order' ) || 0 );
							}
							if (sort.value === 'name') {
								return (a.getAttribute( 'data-name' ) || '').localeCompare( b.getAttribute( 'data-name' ) || '' );
							}
							var delta = Number( a.getAttribute( 'data-price' ) || 0 ) - Number( b.getAttribute( 'data-price' ) || 0 );
							return sort.value === 'price-desc' ? -delta : delta;
						}
					);
					list.forEach(
						function (row) {
							tbody.appendChild( row ); }
					);
				}
			);
		}
		var visible = rows.filter(
			function (row) {
				return row.getAttribute( 'data-ttpct-match' ) === '1'; }
		);
		rows.forEach(
			function (row) {
				row.hidden = row.getAttribute( 'data-ttpct-match' ) !== '1'; }
		);
		var expanded = panel.getAttribute( 'data-expanded' ) === '1';
		var hasMore  = false;
		panel.querySelectorAll( '.ttpct__table-wrap' ).forEach(
			function (tableWrap) {
				var limit         = Number( wrapper && wrapper.getAttribute( 'data-initial-rows' ) || 10 );
				var inquiryLimit = Number( wrapper && wrapper.getAttribute( 'data-inquiry-initial-rows' ) || 2 );
				var groupRows     = Array.prototype.slice.call( tableWrap.querySelectorAll( '[data-ttpct-row]' ) );
				var groupVisible  = groupRows.filter(
					function (row) {
						return row.getAttribute( 'data-ttpct-match' ) === '1'; }
				);
				var pricedVisible = groupVisible.filter(
					function (row) {
						return row.getAttribute( 'data-kind' ) !== 'inquiry'; }
				);
				var inquiryVisible = groupVisible.filter(
					function (row) {
						return row.getAttribute( 'data-kind' ) === 'inquiry'; }
				);
				var initialPriced  = pricedVisible.slice( 0, limit );
				var inquirySlots   = Math.max( 0, limit - initialPriced.length );
				var initialInquiry = inquiryVisible.slice( 0, Math.min( inquiryLimit, inquirySlots ) );
				var initialSet     = new Set( initialPriced.concat( initialInquiry ) );
				if ( groupVisible.length > initialSet.size ) {
					hasMore = true;
				}
				groupVisible.forEach(
					function (row) {
						row.hidden = ! expanded && ! initialSet.has( row );
					}
				);
			}
		);
		var more = panel.querySelector( '[data-ttpct-more]' );
		if (more) {
			more.hidden      = ! hasMore;
			more.textContent = expanded ? more.getAttribute( 'data-less' ) : more.getAttribute( 'data-more' );
		}
		var counter = panel.querySelector( '[data-ttpct-counter]' );
		if (counter) {
			counter.textContent = visible.length + ' / ' + rows.length;
		}
	}

	function getQuantities(wrapper) {
		var quantities = {};
		if ( ! wrapper ) { return quantities; }
		/* Read only the editable quantities in the source combination tables.
		 * Search, sorting, tabs and the generated final-order table must never
		 * be treated as changes to the draft order. */
		wrapper.querySelectorAll( '.ttpct__panel [data-ttpct-row]' ).forEach(
			function (row) {
				var input = row.querySelector( '[data-ttpct-quantity]' );
				var id = row.getAttribute( 'data-variation-id' );
				if ( ! input || ! id ) { return; }
				quantities[id] = Math.max( 0, Math.floor( Number( input.value ) || 0 ) );
			}
		);
		return quantities;
	}

	function createRequestId() {
		if ( window.crypto && 'function' === typeof window.crypto.randomUUID ) {
			return window.crypto.randomUUID();
		}
		return Date.now().toString( 36 ) + '-' + Math.random().toString( 36 ).slice( 2 ) + '-' + Math.random().toString( 36 ).slice( 2 );
	}

	function request(action, wrapper, requestId, quantities) {
		var config = window.ttpctOrder || {};
		var data   = new FormData();
		data.append( 'action', action );
		data.append( 'product_id', wrapper.getAttribute( 'data-product-id' ) );
		data.append( 'nonce', wrapper.getAttribute( 'data-nonce' ) || config.nonce || '' );
		if (action === 'ttpct_save_quantities') {
			data.append( 'quantities', JSON.stringify( quantities || getQuantities( wrapper ) ) );
		}
		if ( action === 'ttpct_add_to_cart' && requestId ) {
			data.append( 'request_id', requestId );
		}
		return fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data } )
			.then( function (response) {
				return response.text().then( function (body) {
					var result;
					try {
						result = JSON.parse( body );
					} catch (error) {
						/* Some security layers return an HTML/browser-check page instead of
						 * the JSON expected from admin-ajax.php. Keep the response readable
						 * so the actual server-side problem can be identified. */
						var excerpt = String( body || '' )
							.replace( /<script[\s\S]*?<\/script>/gi, ' ' )
							.replace( /<style[\s\S]*?<\/style>/gi, ' ' )
							.replace( /<[^>]*>/g, ' ' )
							.replace( /\s+/g, ' ' )
							.trim()
							.slice( 0, 240 );
						var contentType = response.headers.get( 'content-type' ) || 'unknown';
						throw new Error(
							'Invalid server response (HTTP ' + response.status + ', ' + contentType + '). ' +
							( excerpt || ((window.ttpctOrder && window.ttpctOrder.emptyResponse) || 'The server returned an empty response.') )
						);
					}
					return result;
				} );
			} );
	}

	function setStatus(wrapper, message, isError) {
		var status = wrapper.querySelector( '[data-ttpct-status]' );
		if ( ! status) {
			return; }
		status.textContent = message || '';
		status.classList.toggle( 'is-error', ! ! isError );
	}

	function save(wrapper, quantities) {
		if ( hasInvalidQuantityInputs(wrapper) ) { return Promise.reject(new Error(((window.ttpctOrder && window.ttpctOrder.quantityCorrection) || 'Please correct the highlighted quantities before continuing.'))); }
		var config = window.ttpctOrder || {};
		setStatus( wrapper, config.saving || 'Saving…', false );
		return request( 'ttpct_save_quantities', wrapper, null, quantities ).then(
			function (result) {
				if ( ! result || ! result.success) {
					throw new Error( result && result.data && result.data.message ? result.data.message : ((window.ttpctOrder && window.ttpctOrder.saveError) || 'Could not save quantities.') );
				}
				setStatus( wrapper, result.data.message || config.saved || 'Saved.', false );
				return result;
			}
		);
	}

	var confirmedQuantities = new WeakMap();

	function setConfirmedQuantities(wrapper, quantities) {
		confirmedQuantities.set( wrapper, Object.assign( {}, quantities || {} ) );
	}

	function getConfirmedQuantities(wrapper) {
		if ( ! confirmedQuantities.has( wrapper ) ) {
			setConfirmedQuantities( wrapper, getQuantities( wrapper ) );
		}
		return confirmedQuantities.get( wrapper );
	}

	function hasPositiveQuantity(quantities) {
		return Object.keys( quantities || {} ).some( function (id) {
			return Number( quantities[id] ) > 0;
		} );
	}

	function sameQuantities(left, right) {
		var ids = Object.keys( Object.assign( {}, left || {}, right || {} ) );
		return ids.every( function (id) {
			var leftValue = Math.max( 0, Math.floor( Number( (left || {})[id] ) || 0 ) );
			var rightValue = Math.max( 0, Math.floor( Number( (right || {})[id] ) || 0 ) );
			return leftValue === rightValue;
		} );
	}

	function hasFinalOrderRows(wrapper) {
		var content = wrapper ? wrapper.querySelector( '[data-ttpct-ordered-content]' ) : null;
		return !! ( content && content.querySelector( '.ttpct__ordered-table tbody tr' ) );
	}

	function syncAdvancedControls(wrapper) {
		if ( ! wrapper ) { return; }
		var toggle = wrapper.querySelector( '[data-ttpct-advanced-toggle]' );
		var view = wrapper.querySelector( '[data-ttpct-ordered-view]' );
		var button = wrapper.querySelector( '[data-ttpct-show-ordered]' );
		if ( ! toggle || ! view || ! button ) { return; }
		if ( ! hasFinalOrderRows( wrapper ) ) {
			toggle.checked = false;
			view.hidden = true;
			button.hidden = true;
			button.textContent = button.getAttribute( 'data-show-text' );
			return;
		}
		button.hidden = ! toggle.checked;
		if ( ! toggle.checked ) { view.hidden = true; }
		button.textContent = view.hidden ? button.getAttribute( 'data-show-text' ) : button.getAttribute( 'data-hide-text' );
	}

	function refreshOrderControls(wrapper) {
		if ( ! wrapper ) { return; }
		var draft = getQuantities( wrapper );
		var confirmed = getConfirmedQuantities( wrapper );
		var hasDraftQuantity = hasPositiveQuantity( draft );
		var hasOrderedRows = hasFinalOrderRows( wrapper );
		var confirmButtons = wrapper.querySelectorAll( '[data-ttpct-confirm]' );
		var addButton = wrapper.querySelector( '[data-ttpct-add-to-cart]' );
		var clearButton = wrapper.querySelector( '[data-ttpct-clear]' );
		var confirmationUnchanged = sameQuantities( draft, confirmed );
		var hasInvalidQuantities = hasInvalidQuantityInputs(wrapper);
		confirmButtons.forEach( function (confirmButton) {
			confirmButton.disabled = hasInvalidQuantities || confirmationUnchanged;
			confirmButton.classList.toggle( 'is-disabled', confirmButton.disabled );
			confirmButton.setAttribute( 'aria-disabled', confirmButton.disabled ? 'true' : 'false' );
		} );
		if ( addButton ) {
			addButton.disabled = hasInvalidQuantities || ( ! hasDraftQuantity && ! hasOrderedRows );
			addButton.classList.toggle( 'is-disabled', addButton.disabled );
			addButton.setAttribute( 'aria-disabled', addButton.disabled ? 'true' : 'false' );
		}
		if ( clearButton ) {
			clearButton.disabled = ! hasOrderedRows;
			clearButton.classList.toggle( 'is-disabled', clearButton.disabled );
			clearButton.setAttribute( 'aria-disabled', clearButton.disabled ? 'true' : 'false' );
		}
	}

	function refreshAdvancedView(wrapper) {
		var content = wrapper.querySelector( '[data-ttpct-ordered-content]' );
		if ( ! content ) { return; }
		content.textContent = '';
		var selected = [], totalQuantity = 0, grandTotal = 0;
		var confirmed = getConfirmedQuantities( wrapper );
		wrapper.querySelectorAll( '[data-ttpct-row]' ).forEach(function(row) {
			var quantity = Math.max( 0, Math.floor( Number( confirmed[row.getAttribute('data-variation-id')] ) || 0 ) );
			if ( quantity > 0 ) {
				selected.push({ row: row, quantity: quantity });
				totalQuantity += quantity;
				grandTotal += quantity * Number( row.getAttribute( 'data-price' ) || 0 );
			}
		});
		if ( ! selected.length ) {
			content.textContent = wrapper.getAttribute( 'data-no-ordered-values' ) || 'No combinations have been selected yet.';
		} else {
			var showPrimary = wrapper.getAttribute( 'data-show-primary' ) === '1';
			var showImage = wrapper.getAttribute( 'data-show-image' ) === '1';
			var showStock = wrapper.getAttribute( 'data-show-stock' ) === '1';
			var currencyLabel = wrapper.getAttribute('data-currency-label') || '';
			var labels = [wrapper.getAttribute('data-ordered-number-label') || 'No.', wrapper.getAttribute('data-ordered-combination-label') || 'Combination'];
			if (showPrimary) { labels.push(wrapper.getAttribute('data-ordered-primary-label') || 'Primary value'); }
			if (showImage) { labels.push(wrapper.getAttribute('data-ordered-image-label') || 'Image'); }
			labels.push((wrapper.getAttribute('data-ordered-price-label') || 'Unit price') + (currencyLabel ? ' (' + currencyLabel + ')' : ''));
			if (showStock) { labels.push(wrapper.getAttribute('data-ordered-stock-label') || 'Availability'); }
			labels.push(wrapper.getAttribute('data-ordered-quantity-label') || 'Quantity', (wrapper.getAttribute('data-ordered-total-label') || 'Line total') + (currencyLabel ? ' (' + currencyLabel + ')' : ''), wrapper.getAttribute('data-ordered-remove-label') || 'Remove');
			var table = document.createElement('table');
			table.className = 'shop_table ttpct__table ttpct__ordered-table';
			var orderedWeights = [6, 22];
			if (showPrimary) { orderedWeights.push(12); }
			if (showImage) { orderedWeights.push(9); }
			orderedWeights.push(14);
			if (showStock) { orderedWeights.push(11); }
			orderedWeights.push(10, 16, 8);
			var weightTotal = orderedWeights.reduce(function(sum, weight) { return sum + weight; }, 0);
			var colgroup = document.createElement('colgroup');
			orderedWeights.forEach(function(weight) {
				var col = document.createElement('col');
				col.style.width = (weight * 100 / weightTotal).toFixed(4) + '%';
				colgroup.appendChild(col);
			});
			table.appendChild(colgroup);
			var head = document.createElement('thead'), headRow = document.createElement('tr');
			labels.forEach(function(label) { var th = document.createElement('th'); th.textContent = label; headRow.appendChild(th); });
			head.appendChild(headRow); table.appendChild(head);
			var body = document.createElement('tbody');
			selected.forEach(function(item, index) {
				var row = item.row, cells = row.children, price = Number(row.getAttribute('data-price') || 0);
				var tr = document.createElement('tr');
				function addText(value) { var td = document.createElement('td'); td.textContent = value; tr.appendChild(td); return td; }
				var numberCell = addText(String(index + 1)); numberCell.className = 'ttpct__number-cell';
				addText(row.getAttribute('data-name') || '');
				var sourceIndex = 2;
				if (showPrimary) { addText(cells[sourceIndex] ? cells[sourceIndex].textContent.trim() : ''); sourceIndex++; }
				if (showImage) {
					var imageCell = document.createElement('td'), sourceImage = row.querySelector('.ttpct__image');
					if (sourceImage) { imageCell.appendChild(sourceImage.cloneNode(true)); }
					tr.appendChild(imageCell); sourceIndex++;
				}
				addText(cells[sourceIndex] ? cells[sourceIndex].textContent.trim() : formatPrice(price)); sourceIndex++;
				if (showStock) { addText(cells[sourceIndex] ? cells[sourceIndex].textContent.trim() : ''); sourceIndex++; }
				var quantityCell = document.createElement('td'), quantityInput = document.createElement('input');
				quantityInput.type = 'number'; quantityInput.min = '0'; quantityInput.step = row.getAttribute('data-quantity-step') || '1'; quantityInput.inputMode = 'numeric';
				var rowMaximum = Number(row.getAttribute('data-max-purchase') || -1);
				if ( rowMaximum > 0 ) { quantityInput.max = String(rowMaximum); }
				quantityInput.className = 'ttpct__quantity'; quantityInput.value = String(item.quantity);
				quantityInput.setAttribute('data-min-purchase', row.getAttribute('data-min-purchase') || '1');
				quantityInput.setAttribute('data-max-purchase', row.getAttribute('data-max-purchase') || '-1');
				quantityInput.setAttribute('data-quantity-step', row.getAttribute('data-quantity-step') || '1');
				quantityInput.setAttribute('data-ttpct-advanced-quantity', row.getAttribute('data-variation-id'));
				quantityCell.appendChild(quantityInput);
				var quantityError = document.createElement('span');
				quantityError.className = 'ttpct__quantity-error';
				quantityError.setAttribute('data-ttpct-quantity-error', '');
				quantityError.hidden = true;
				quantityCell.appendChild(quantityError);
				tr.appendChild(quantityCell);
				addText(formatPrice(item.quantity * price));
				var actionCell = document.createElement('td'), removeButton = document.createElement('button');
				removeButton.type = 'button'; removeButton.className = 'button ttpct__remove-ordered';
				var removeLabel = (window.ttpctOrder && window.ttpctOrder.removeLabel) || 'Remove';
				var removeText = document.createElement('span'); removeText.textContent = removeLabel; removeButton.appendChild(removeText);
				removeButton.setAttribute('data-ttpct-remove-ordered', row.getAttribute('data-variation-id'));
				removeButton.setAttribute('aria-label', removeLabel + ': ' + (row.getAttribute('data-name') || ''));
				removeButton.setAttribute('title', removeLabel);
				actionCell.appendChild(removeButton); tr.appendChild(actionCell); body.appendChild(tr);
			});
			table.appendChild(body); content.appendChild(table);
		}
		var rowsOutput = wrapper.querySelector('[data-ttpct-all-rows]');
		var quantityOutput = wrapper.querySelector('[data-ttpct-all-quantity]');
		var totalOutput = wrapper.querySelector('[data-ttpct-all-total]');
		if (rowsOutput) { rowsOutput.textContent = String(selected.length); }
		if (quantityOutput) { quantityOutput.textContent = String(totalQuantity); }
		if (totalOutput) { totalOutput.textContent = formatPrice(grandTotal); }
		syncAdvancedControls( wrapper );
		refreshOrderControls( wrapper );
	}

	function resetOrderForm(wrapper) {
		if ( ! wrapper ) { return; }
		clearTimeout( saveTimers.get( wrapper ) );
		wrapper.querySelectorAll( '[data-ttpct-quantity]' ).forEach( function(input) {
			input.value = '0';
		});
		wrapper.querySelectorAll( '.ttpct__panel' ).forEach( updatePanel );
		setConfirmedQuantities( wrapper, {} );
		var advancedToggle = wrapper.querySelector( '[data-ttpct-advanced-toggle]' );
		var orderedView = wrapper.querySelector( '[data-ttpct-ordered-view]' );
		if ( advancedToggle ) { advancedToggle.checked = false; }
		if ( orderedView ) { orderedView.hidden = true; }
		refreshAdvancedView( wrapper );
		refreshOrderControls( wrapper );
	}

	var saveTimers = new WeakMap();
	var pendingCartRequestIds = new WeakMap();
	document.addEventListener(
		'click',
		function (event) {
			var removeOrderedButton = event.target.closest( '[data-ttpct-remove-ordered]' );
			if ( removeOrderedButton ) {
				var removeWrapper = removeOrderedButton.closest( '[data-ttpct]' );
				var removeId = removeOrderedButton.getAttribute( 'data-ttpct-remove-ordered' );
				var removeSource = removeWrapper ? removeWrapper.querySelector( '[data-variation-id="' + removeId + '"] [data-ttpct-quantity]' ) : null;
				if ( removeSource ) {
					removeSource.value = '0';
					var removePanel = removeSource.closest( '.ttpct__panel' );
					if ( removePanel ) { updatePanel( removePanel ); }
					setConfirmedQuantities( removeWrapper, getQuantities( removeWrapper ) );
					refreshAdvancedView( removeWrapper );
					refreshOrderControls( removeWrapper );
					clearTimeout( saveTimers.get( removeWrapper ) );
					saveTimers.set( removeWrapper, setTimeout( function () {
						save( removeWrapper ).catch( function (error) { setStatus( removeWrapper, error.message, true ); } );
					}, 300 ) );
				}
				return;
			}
			var orderedButton = event.target.closest( '[data-ttpct-show-ordered]' );
			if ( orderedButton ) {
				var orderedWrapper = orderedButton.closest( '[data-ttpct]' );
				var orderedView    = orderedWrapper ? orderedWrapper.querySelector( '[data-ttpct-ordered-view]' ) : null;
				if ( orderedView ) {
					orderedView.hidden        = ! orderedView.hidden;
					orderedButton.textContent = orderedView.hidden ? orderedButton.getAttribute( 'data-show-text' ) : orderedButton.getAttribute( 'data-hide-text' );
					if ( ! orderedView.hidden ) {
						refreshAdvancedView( orderedWrapper ); }
				}
				return;
			}
			var moreButton = event.target.closest( '[data-ttpct-more]' );
			if (moreButton) {
				var morePanel = moreButton.closest( '.ttpct__panel' ); morePanel.setAttribute( 'data-expanded', morePanel.getAttribute( 'data-expanded' ) === '1' ? '0' : '1' ); applyTools( morePanel ); return; }
			var tab = event.target.closest( '.ttpct__tab' );
			if (tab) {
				var wrapper = tab.closest( '[data-ttpct]' );
				if ( ! wrapper) {
					return; }
				wrapper.querySelectorAll( '.ttpct__tab' ).forEach(
					function (item) {
						var active = item === tab;
						item.classList.toggle( 'is-active', active );
						item.setAttribute( 'aria-selected', active ? 'true' : 'false' );
						item.setAttribute( 'tabindex', active ? '0' : '-1' );
					}
				);
				wrapper.querySelectorAll( '.ttpct__panel' ).forEach(
					function (panel) {
						panel.hidden = panel.id !== tab.getAttribute( 'aria-controls' );
					}
				);
				/* Keep the confirmation controls in every primary-value panel
				 * synchronized with the product-wide draft and confirmed maps. */
				refreshOrderControls( wrapper );
				return;
			}

			var confirmButton = event.target.closest( '[data-ttpct-confirm]' );
			if ( confirmButton ) {
				var confirmWrapper = confirmButton.closest( '[data-ttpct]' );
				if ( ! confirmWrapper || confirmButton.disabled ) { return; }
				confirmButton.disabled = true;
				clearTimeout( saveTimers.get( confirmWrapper ) );
				setStatus( confirmWrapper, (window.ttpctOrder && window.ttpctOrder.confirming) || (window.ttpctOrder && window.ttpctOrder.saving) || 'Confirming quantities…', false );
				save( confirmWrapper ).then( function () {
					setConfirmedQuantities( confirmWrapper, getQuantities( confirmWrapper ) );
					var advancedToggle = confirmWrapper.querySelector( '[data-ttpct-advanced-toggle]' );
					var orderedView = confirmWrapper.querySelector( '[data-ttpct-ordered-view]' );
					var orderedButton = confirmWrapper.querySelector( '[data-ttpct-show-ordered]' );
					if ( advancedToggle ) {
						advancedToggle.checked = true;
						advancedToggle.dispatchEvent( new Event( 'change', { bubbles: true } ) );
						if ( orderedView ) { orderedView.hidden = false; }
						if ( orderedButton ) {
							orderedButton.hidden = false;
						orderedButton.textContent = orderedButton.getAttribute( 'data-hide-text' );
					}
						refreshAdvancedView( confirmWrapper );
					}
					setStatus( confirmWrapper, (window.ttpctOrder && window.ttpctOrder.confirmed) || 'Selected quantities confirmed.', false );
				} ).catch( function (error) {
					setStatus( confirmWrapper, error.message, true );
				} ).finally( function () {
					refreshOrderControls( confirmWrapper );
				} );
				return;
			}
			var clearButton = event.target.closest( '[data-ttpct-clear]' );
			if (clearButton) {
				var clearWrapper = clearButton.closest( '[data-ttpct]' );
				if ( ! clearWrapper || clearButton.disabled || ! window.confirm( clearWrapper.getAttribute( 'data-clear-confirm' ) || (window.ttpctOrder && window.ttpctOrder.clearFallback) || 'Clear quantities for this product?' )) {
					return;
				}
				clearButton.disabled = true;
				request( 'ttpct_clear_quantities', clearWrapper ).then(
					function (result) {
						if ( ! result || ! result.success) {
							throw new Error( result && result.data && result.data.message ? result.data.message : (window.ttpctOrder && window.ttpctOrder.clearError) || 'Could not clear quantities.' );
						}
						clearWrapper.querySelectorAll( '[data-ttpct-quantity]' ).forEach(
							function (input) {
								input.value = '0'; }
						);
						clearWrapper.querySelectorAll( '.ttpct__panel' ).forEach( updatePanel );
						setConfirmedQuantities( clearWrapper, {} );
						refreshAdvancedView( clearWrapper );
						refreshOrderControls( clearWrapper );
						setStatus( clearWrapper, result.data.message || (window.ttpctOrder && window.ttpctOrder.clearSuccess) || 'Quantities cleared.', false );
					}
				).catch(
					function (error) {
						setStatus( clearWrapper, error.message, true ); }
				).finally(
					function () {
						refreshOrderControls( clearWrapper );
					}
				);
				return;
			}
			var addButton = event.target.closest( '[data-ttpct-add-to-cart]' );
			if ( ! addButton) {
				return; }
			var orderWrapper = addButton.closest( '[data-ttpct]' );
			if ( ! orderWrapper || addButton.disabled) {
				return; }
			if ( hasInvalidQuantityInputs(orderWrapper) ) { setStatus(orderWrapper, ((window.ttpctOrder && window.ttpctOrder.quantityCorrection) || 'Please correct the highlighted quantities before continuing.'), true); return; }
			addButton.disabled = true;
			var config = window.ttpctOrder || {};
			var requestId = pendingCartRequestIds.get( orderWrapper ) || createRequestId();
			pendingCartRequestIds.set( orderWrapper, requestId );
			if ( typeof addButton.dataset.originalText === 'undefined' ) {
				addButton.dataset.originalText = addButton.textContent;
			}
			addButton.textContent = config.submitting || config.adding || (window.ttpctOrder && window.ttpctOrder.submitting) || 'Submitting order…';
			setStatus( orderWrapper, config.adding || (window.ttpctOrder && window.ttpctOrder.addFallback) || 'Adding to cart…', false );
			clearTimeout( saveTimers.get( orderWrapper ) );
			var draftQuantities = getQuantities( orderWrapper );
			/* Confirmed rows take priority; use draft quantities only when the final-order table is empty. */
			var orderQuantities = hasFinalOrderRows( orderWrapper ) ? getConfirmedQuantities( orderWrapper ) : draftQuantities;
			save( orderWrapper, orderQuantities ).then(
				function () {
					return request( 'ttpct_add_to_cart', orderWrapper, requestId );
				}
			).then(
				function (result) {
					if ( ! result || ! result.success) {
						throw new Error( result && result.data && result.data.message ? result.data.message : config.cartError || (window.ttpctOrder && window.ttpctOrder.addError) || 'Could not add items.' );
					}
					/* Clear server-side temporary quantities only after the cart accepted the order.
					 * The request ID keeps a retry safe if the response is interrupted. */
					pendingCartRequestIds.delete( orderWrapper );
					return request( 'ttpct_clear_quantities', orderWrapper ).then( function(clearResult) { return clearResult; }, function() { return null; } ).then( function(clearResult) {
						resetOrderForm( orderWrapper );
						addButton.textContent = addButton.dataset.originalText;
						setStatus( orderWrapper, result.data.message + ( clearResult && clearResult.success ? '' : ' Your cart was updated, but temporary quantities could not be cleared on the server.' ), ! clearResult || ! clearResult.success );
						if ( result.data.cart_url ) {
							var link = document.createElement( 'a' );
							link.href = result.data.cart_url;
							link.textContent = ' ' + (config.cartLabel || 'View cart');
							link.className = 'ttpct__cart-link';
							orderWrapper.querySelector( '[data-ttpct-status]' ).appendChild( link );
						}
					});
				}
			).catch(
				function (error) {
					addButton.textContent = addButton.dataset.originalText || addButton.textContent;
					setStatus( orderWrapper, error.message, true );
				}
			).finally(
				function () {
					refreshOrderControls( orderWrapper );
				}
			);
		}
	);

	document.addEventListener(
		'input',
		function (event) {
			if (event.target.matches( '[data-ttpct-search]' )) {
				applyTools( event.target.closest( '.ttpct__panel' ) ); return; }
			if ( event.target.matches( '[data-ttpct-advanced-quantity]' ) ) {
				var advancedWrapper = event.target.closest( '[data-ttpct]' );
				var variationId     = event.target.getAttribute( 'data-ttpct-advanced-quantity' );
				var sourceInput     = null;
				if ( advancedWrapper ) {
					var sourceRow = advancedWrapper.querySelector( '[data-variation-id="' + variationId + '"]' );
					sourceInput   = sourceRow ? sourceRow.querySelector( '[data-ttpct-quantity]' ) : null;
				}
				if ( sourceInput ) {
					sourceInput.value = event.target.value;
					validateQuantityInput(event.target);
					validateQuantityInput(sourceInput);
					var sourcePanel = sourceInput.closest('.ttpct__panel');
					if ( sourcePanel ) { updatePanel(sourcePanel); }
					refreshOrderControls(advancedWrapper);
					if ( hasInvalidQuantityInputs(advancedWrapper) ) { return; }
					setConfirmedQuantities(advancedWrapper, getQuantities(advancedWrapper));
					refreshAdvancedView(advancedWrapper);
					refreshOrderControls(advancedWrapper);
					clearTimeout(saveTimers.get(advancedWrapper));
					saveTimers.set(advancedWrapper, setTimeout(function() {
						save(advancedWrapper, getConfirmedQuantities(advancedWrapper)).catch(function(error) { setStatus(advancedWrapper, error.message, true); });
					}, 600));
				}
				return;
			}
			if ( ! event.target.matches( '[data-ttpct-quantity]' )) {
				return; }
			var panel   = event.target.closest( '.ttpct__panel' );
			var wrapper = event.target.closest( '[data-ttpct]' );
			validateQuantityInput(event.target);
			if (panel) { updatePanel( panel ); }
			refreshOrderControls( wrapper );
			/* Main-table quantities remain drafts until the confirmation button is used. */
		}
	);

	document.addEventListener(
		'change',
		function (event) {
			if ( event.target.matches( '[data-ttpct-advanced-quantity]' ) ) {
				var advancedWrapper = event.target.closest( '[data-ttpct]' );
				if ( advancedWrapper ) {
					refreshAdvancedView( advancedWrapper );
				}
				return;
			}
			if ( event.target.matches( '[data-ttpct-advanced-toggle]' ) ) {
				var advancedWrapper = event.target.closest( '[data-ttpct]' );
				var orderedView     = advancedWrapper ? advancedWrapper.querySelector( '[data-ttpct-ordered-view]' ) : null;
				var orderedButton   = advancedWrapper ? advancedWrapper.querySelector( '[data-ttpct-show-ordered]' ) : null;
				if ( orderedView && orderedButton ) {
					orderedButton.hidden = ! event.target.checked;
					if ( ! event.target.checked ) {
						orderedView.hidden        = true;
						orderedButton.textContent = orderedButton.getAttribute( 'data-show-text' );
					}
					refreshAdvancedView( advancedWrapper );
				}
				return;
			}
			if (event.target.matches( '[data-ttpct-filter], [data-ttpct-sort]' )) {
				applyTools( event.target.closest( '.ttpct__panel' ) ); return; }
			if ( ! event.target.matches( '[data-ttpct-quantity]' )) {
				return; }
			var input   = event.target;
			validateQuantityInput(input);
			var panel   = input.closest( '.ttpct__panel' );
			if (panel) {
				updatePanel( panel ); }
			refreshOrderControls( input.closest( '[data-ttpct]' ) );
		}
	);

	document.addEventListener(
		'DOMContentLoaded',
		function () {
			document.querySelectorAll( '[data-ttpct]' ).forEach( function(wrapper) {
				setConfirmedQuantities( wrapper, getQuantities( wrapper ) );
				refreshAdvancedView( wrapper );
				syncAdvancedControls( wrapper );
				refreshOrderControls( wrapper );
			});
			document.querySelectorAll( '.ttpct__panel' ).forEach(
				function (panel) {
					updatePanel( panel ); applyTools( panel ); }
			);
		}
	);

	document.addEventListener( 'pageshow', function () {
		document.querySelectorAll( '[data-ttpct]' ).forEach( function(wrapper) {
			syncAdvancedControls( wrapper );
			refreshOrderControls( wrapper );
		});
	});
}());
