import flatpickr from 'flatpickr';
import countries from 'country-list';
import intlTelInput from 'intl-tel-input';
import {
	escapeHtml,
	getJQuery,
	getUrlParam,
	parseRangeValue,
	readElementConfig,
	request,
	updateUrlParams,
} from './shared';

export const BOOKING_WIDGET_ROLE_MAPS = {
	single: {
		form: 'booking-search-form',
		daterange: 'daterange',
		checkin: 'checkin',
		checkout: 'checkout',
		roomsMain: 'rooms-main',
		roomsAvailable: 'rooms-available',
		datesCart: 'dates-cart',
		roomsCart: 'rooms-cart',
		billCart: 'bill-cart',
		goStep2: 'go-step-2',
		step1: 'step-1',
		step2: 'step-2',
		roomModal: 'room-modal',
		roomModalBody: 'room-modal-body',
		reservationForm: 'reservation-form',
		formLeft: 'form-left',
		formRight: 'form-right',
		roomsInvoice: 'rooms-invoice',
		guestCountry: 'guest-country',
		guestPhone: 'guest-phone',
		backStep1: 'back-step-1',
	},
	directory: {
		form: 'booking-search-form',
		step1: 'step-1',
		step2: 'step-2',
		roomsMain: 'rooms-main',
		daterange: 'daterange',
		checkin: 'checkin',
		checkout: 'checkout',
		resultsShell: 'directory-results-shell',
		datesCart: 'dates-cart',
		roomsCart: 'rooms-cart',
		billCart: 'bill-cart',
		goStep2: 'go-step-2',
		backStep1: 'back-step-1',
		reservationForm: 'reservation-form',
		formLeft: 'form-left',
		formRight: 'form-right',
		roomsInvoice: 'rooms-invoice',
		guestCountry: 'guest-country',
		guestPhone: 'guest-phone',
		roomModal: 'room-modal',
		roomModalBody: 'room-modal-body',
	},
};

export const BOOKING_DATE_QUERY_PARAM_KEYS = {
	single: {
		checkin: 'checkin',
		checkout: 'checkout',
	},
	directory: {
		checkin: 'checkin',
		checkout: 'checkout',
	},
	directoryLegacy: {
		checkin: 'cbint_directory_checkin',
		checkout: 'cbint_directory_checkout',
	},
};

export const BOOKING_REVIEW_PLACEHOLDER_TEXT = 'Select your rooms to review the booking summary.';

export function normalizeBookingWidgetConfig(rawConfig = {}, defaults = {}) {
	const config = {
		...defaults,
		...(rawConfig && typeof rawConfig === 'object' ? rawConfig : {}),
	};

	config.id = Number.parseInt(config.id, 10) || 0;
	config.post_id = Number.parseInt(config.post_id, 10) || 0;
	config.widget_id = String(config.widget_id || '');
	config.key = String(config.key || '');
	config.access_token = String(config.access_token || '');
	config.property = String(config.property || '');
	config.redirect = String(config.redirect || '');
	config.post_permalink = String(config.post_permalink || '');
	config.source_mode = String(config.source_mode || defaults.source_mode || 'single');
	config.active_source_id = Number.parseInt(config.active_source_id, 10) || 0;
	config.result_mode = String(config.result_mode || defaults.result_mode || 'grouped');
	config.empty_state_text = String(config.empty_state_text || defaults.empty_state_text || '');
	config.source_ids = normalizeSourceIds(config.source_ids);

	if (!config.active_source_id && config.source_ids.length > 0) {
		config.active_source_id = config.source_ids[0];
	}

	return config;
}

export function normalizeSourceIds(sourceIds) {
	if (typeof sourceIds === 'string') {
		sourceIds = sourceIds.split(',');
	}

	if (!Array.isArray(sourceIds)) {
		return [];
	}

	return [...new Set(sourceIds.map((sourceId) => Number.parseInt(sourceId, 10)).filter((sourceId) => sourceId > 0))];
}

export function createBookingWidgetState(overrides = {}) {
	const baseState = {
		requestIndex: 0,
		fees: [],
		feeMap: {},
		dateRange: null,
		sourceScope: {
			mode: 'single',
			sourceIds: [],
			activeSourceId: 0,
		},
		selection: {
			rooms: [],
		},
	};

	return {
		...baseState,
		...overrides,
		sourceScope: {
			...baseState.sourceScope,
			...(overrides.sourceScope || {}),
		},
		selection: {
			...baseState.selection,
			...(overrides.selection || {}),
		},
	};
}

export function collectRoleElements($root, roleMap = {}) {
	const elements = {};

	Object.entries(roleMap).forEach(([key, role]) => {
		elements[`$${key}`] = $root.find(`[data-role="${role}"]`).first();
	});

	return elements;
}

export function createBookingWidgetRuntimeContext(root, { configDefaults = {}, roleMap = {} } = {}) {
	const $ = getJQuery();
	const $root = $(root);
	const config = normalizeBookingWidgetConfig(readElementConfig($root), configDefaults);
	const state = createBookingWidgetState({
		sourceScope: {
			mode: config.source_mode,
			sourceIds: config.source_ids,
			activeSourceId: config.active_source_id,
		},
	});

	return {
		$,
		$root,
		config,
		state,
		elements: collectRoleElements($root, roleMap),
	};
}

export function getBookingDateRangeFromValue(value) {
	const [checkin, checkout] = parseRangeValue(value);

	if (!checkin || !checkout) {
		return null;
	}

	return { checkin, checkout };
}

export function getBookingDateRangeFromParams(keys = { checkin: 'checkin', checkout: 'checkout' }, fallbackKeys = []) {
	const keySets = [keys, ...(Array.isArray(fallbackKeys) ? fallbackKeys : [])];

	for (const keySet of keySets) {
		const checkin = getUrlParam(keySet?.checkin || '');
		const checkout = getUrlParam(keySet?.checkout || '');

		if (checkin && checkout) {
			return { checkin, checkout };
		}
	}

	return null;
}

export function initializeBookingDateRangePicker($input, { queryParamKeys = BOOKING_DATE_QUERY_PARAM_KEYS.single, fallbackQueryParamKeys = [], onClose = null } = {}) {
	if (!$input || !$input.length) {
		return null;
	}

	const dateRange = getBookingDateRangeFromParams(queryParamKeys, fallbackQueryParamKeys);
	const hasDates = !!dateRange;

	return flatpickr($input[0], {
		mode: 'range',
		dateFormat: 'Y-m-d',
		minDate: 'today',
		defaultDate: hasDates ? [dateRange.checkin, dateRange.checkout] : null,
		onClose: (...args) => {
			if (typeof onClose === 'function') {
				onClose(...args);
			}
		},
	});
}

export function writeBookingDateRangeToParams(dateRange, keys = { checkin: 'checkin', checkout: 'checkout' }, extraKeySets = []) {
	if (!dateRange) {
		return;
	}

	const params = {};

	[keys, ...(Array.isArray(extraKeySets) ? extraKeySets : [])]
		.filter((keySet) => keySet && keySet.checkin && keySet.checkout)
		.forEach((keySet) => {
			params[keySet.checkin] = dateRange.checkin;
			params[keySet.checkout] = dateRange.checkout;
		});

	updateUrlParams(params);
}

export function syncBookingDateRangeFields(fields = {}, dateRange = null) {
	const checkin = dateRange?.checkin || '';
	const checkout = dateRange?.checkout || '';

	if (fields.$checkin && fields.$checkin.length) {
		fields.$checkin.val(checkin);
	}

	if (fields.$checkout && fields.$checkout.length) {
		fields.$checkout.val(checkout);
	}
}

export function buildBookingStaySummary(dateRange, displayValue = '') {
	if (!dateRange || !dateRange.checkin || !dateRange.checkout) {
		return null;
	}

	const nights = (new Date(dateRange.checkout) - new Date(dateRange.checkin)) / 86400000;
	const rangeLabel = displayValue || `${dateRange.checkin} to ${dateRange.checkout}`;

	return {
		nights,
		nightsLabel: `${nights} Nights`,
		rangeLabel,
	};
}

export function updateBookingDatesSummary({ $reservationForm, $datesCart, dateRange, displayValue = '' }) {
	if (!dateRange) {
		if ($datesCart && $datesCart.length) {
			$datesCart.empty();
		}

		return null;
	}

	const staySummary = buildBookingStaySummary(dateRange, displayValue);

	if (!staySummary) {
		if ($datesCart && $datesCart.length) {
			$datesCart.empty();
		}

		return null;
	}

	if ($reservationForm && $reservationForm.length) {
		$reservationForm.find('input[name="startDate"]').val(dateRange.checkin);
		$reservationForm.find('input[name="endDate"]').val(dateRange.checkout);
	}

	if ($datesCart && $datesCart.length) {
		$datesCart.html(`<p>${staySummary.nightsLabel}</p><h4>${staySummary.rangeLabel}</h4>`);
	}

	return staySummary;
}

export function syncBookingDateSelection(runtime, { displayValue = '' } = {}) {
	const dateRange = getBookingDateRangeFromValue(runtime?.$daterange?.val());

	runtime.state.dateRange = dateRange;
	syncBookingDateRangeFields(
		{
			$checkin: runtime.$checkin,
			$checkout: runtime.$checkout,
		},
		dateRange
	);
	updateBookingDatesSummary({
		$reservationForm: runtime.$reservationForm,
		$datesCart: runtime.$datesCart,
		dateRange,
		displayValue: displayValue || runtime?.$daterange?.val() || '',
	});

	return dateRange;
}

export function initializeBookingAutoDateSearch(runtime, {
	queryParamKeys = BOOKING_DATE_QUERY_PARAM_KEYS.single,
	fallbackQueryParamKeys = [],
	extraQueryParamKeys = [],
	additionalUrlParams = {},
	revealRoomsMain = false,
	runSearchOnInit = true,
	onDateRangeSelected = null,
} = {}) {
	const applySelection = ({ shouldSearch = true } = {}) => {
		const dateRange = syncBookingDateSelection(runtime);

		if (!dateRange) {
			return null;
		}

		writeBookingDateRangeToParams(dateRange, queryParamKeys, extraQueryParamKeys);

		if (additionalUrlParams && Object.keys(additionalUrlParams).length > 0) {
			updateUrlParams(additionalUrlParams);
		}

		if (revealRoomsMain && runtime.$roomsMain?.length && runtime.$roomsMain.hasClass('visually-hidden')) {
			runtime.$roomsMain.removeClass('visually-hidden');
		}

		if (shouldSearch && typeof onDateRangeSelected === 'function') {
			onDateRangeSelected(dateRange);
		}

		return dateRange;
	};

	const picker = initializeBookingDateRangePicker(runtime.$daterange, {
		queryParamKeys,
		fallbackQueryParamKeys,
		onClose: () => {
			applySelection();
		},
	});
	const hasDates = Array.isArray(picker?.selectedDates) && picker.selectedDates.length === 2;

	if (hasDates) {
		applySelection({ shouldSearch: runSearchOnInit });
	}

	return {
		picker,
		applySelection,
	};
}

export function populateBookingCountryOptions($select) {
	if (!$select || !$select.length || $select.children().length > 0) {
		return;
	}

	countries.getData().forEach((country) => {
		$select.append(`<option value="${country.code}">${country.name} (${country.code})</option>`);
	});
}

export function initializeBookingPhoneInput($input) {
	if (!$input || !$input.length) {
		return null;
	}

	return intlTelInput($input[0], {
		initialCountry: 'co',
		preferredCountries: ['co', 'us', 'mx'],
		separateDialCode: true,
	});
}

export function getBookingCurrencyCode(currencyLabel = '') {
	const label = String(currencyLabel || '').trim();

	if (!label) {
		return '';
	}

	const parts = label.split(/\s+/);

	return parts[parts.length - 1] || '';
}

export function buildBookingInvoiceMarkup(invoiceData = {}, { currencyLabel = '', subtotal = 0, totalFees = 0, grandTotal = 0 } = {}) {
	const rooms = Array.isArray(invoiceData.rooms) ? invoiceData.rooms : [];
	const adults = Array.isArray(invoiceData.adults) ? invoiceData.adults : [];
	const children = Array.isArray(invoiceData.children) ? invoiceData.children : [];
	const roomMarkup = rooms.map((room) => {
		const adultCount = adults.find((item) => item.roomID === room.roomID)?.quantity || 0;
		const childCount = children.find((item) => item.roomID === room.roomID)?.quantity || 0;

		return `
			<div class="invoice-room">
				<h4>Room: ${escapeHtml(room.roomName)}</h4>
				<div class="invoice-room-item" data-roomid="${escapeHtml(room.roomID)}">
					<p>Adults: ${adultCount}, Children: ${childCount}</p>
				</div>
			</div>
		`;
	}).join('');

	return `
		${roomMarkup}
		<h4 id="amount">Subtotal: <small>${escapeHtml(currencyLabel)}</small> ${subtotal.toLocaleString()}</h4>
		<h4 id="feesamount">Fees: <small>${escapeHtml(currencyLabel)}</small> ${totalFees.toLocaleString()}</h4>
		<h3 id="finalamount">Total: <small>${escapeHtml(currencyLabel)}</small> ${grandTotal.toLocaleString()}</h3>
	`;
}

export function closeBookingModal({ $root, $roomModal, $roomModalBody }) {
	$roomModal.fadeOut(500);
	const description = $roomModalBody.html();
	$root.find('.current-modal').html(description).removeClass('current-modal');
}

export function openBookingRoomDetails(runtime, event) {
	const $button = runtime.$(event.currentTarget);
	const $card = $button.closest('.room-card');
	const $description = $card.find('div.room-description').first();
	const content = $description.html();

	$description.html('').addClass('current-modal');
	runtime.$roomModalBody.html(content);
	runtime.$roomModal.fadeIn(500);
}

export function showBookingReviewStep(runtime, { scrollOffset = 124 } = {}) {
	runtime.$step1.hide();
	runtime.$step2.fadeIn(500);

	if (runtime.$step2.length) {
		runtime.$('html, body').animate({ scrollTop: runtime.$step2.offset().top - scrollOffset }, 500);
	}
}

export function hideBookingReviewStep(runtime) {
	runtime.$step2.hide();
	runtime.$step1.fadeIn(500);
}

export function toggleBookingStepButton($button, hasSelection = false) {
	if (!$button || !$button.length) {
		return;
	}

	$button.prop('disabled', !hasSelection).toggleClass('disabled', !hasSelection);
}

export function updateBookingGuestSelectors($, $form) {
	const maxGuests = parseInt($form.find('input[name="maxGuests"]').val(), 10) || 0;
	const $adults = $form.find('select.adults');
	const $children = $form.find('select.children');
	let adults = parseInt($adults.val(), 10) || 0;
	let children = parseInt($children.val(), 10) || 0;

	if (adults < 1) {
		adults = 1;
		$adults.val(adults);
	}

	if (children >= maxGuests) {
		children = Math.max(maxGuests - 1, 0);
		$children.val(children);
	}

	$adults.find('option').each((_, option) => {
		const value = parseInt($(option).val(), 10);
		$(option).toggle(value + children <= maxGuests);
	});

	$children.find('option').each((_, option) => {
		const value = parseInt($(option).val(), 10);
		$(option).toggle(value + adults <= maxGuests);
	});
}

export function renderBookingBillCart($billCart, $roomsCart, appliedFees = [], totalFees = 0, totalAll = 0) {
	const currency = $roomsCart.find('.cart-room').first().find('small').text();
	const grandTotal = totalAll + totalFees;
	const feesHtml = appliedFees.length > 0
		? appliedFees.map((fee) => `
			<div class="bill-item fee">
				<span><small>(${fee.name})</small></span>
				<small>${currency}</small>
				<span class="amount">${fee.value.toLocaleString()}</span>
			</div>
		`).join('')
		: `
			<div class="bill-item fee empty">
				<span>No fees applied</span>
				<span class="amount">0</span>
			</div>
		`;

	$billCart.empty().append(`
		<div class="bill-item subtotal">
			<span>Subtotal</span><small>${currency}</small>
			<span class="amount" id="bill-subtotal">${totalAll.toLocaleString()}</span>
		</div>
		<div class="bill-fees-list" id="bill-fees">${feesHtml}</div>
		<div class="bill-item total-fees">
			<span>Total Fees</span>
			<small>${currency}</small>
			<span class="amount" id="bill-total-fees">${totalFees.toLocaleString()}</span>
		</div>
		<div class="bill-item grand-total">
			<span>Grand Total</span>
			<small>${currency}</small>
			<span class="amount" id="bill-grand-total">${grandTotal.toLocaleString()}</span>
		</div>
	`);

	$billCart.data('totalFees', totalFees);
}

export function calculateBookingFees({
	invoiceData = {},
	totalAll = 0,
	checkin = '',
	checkout = '',
	feeMap = {},
} = {}) {
	const rooms = Array.isArray(invoiceData.rooms) ? invoiceData.rooms : [];
	const adults = Array.isArray(invoiceData.adults) ? invoiceData.adults : [];
	const children = Array.isArray(invoiceData.children) ? invoiceData.children : [];
	const appliedFees = [];
	let totalFees = 0;
	const roomsBySource = {};

	rooms.forEach((room) => {
		const sourcePostId = Number(room.sourcePostId || 0);

		if (!roomsBySource[sourcePostId]) {
			roomsBySource[sourcePostId] = [];
		}

		roomsBySource[sourcePostId].push(room);
	});

	Object.entries(roomsBySource).forEach(([sourcePostId, sourceRooms]) => {
		const numericSourcePostId = Number(sourcePostId);
		const fees = Array.isArray(feeMap[numericSourcePostId]) ? feeMap[numericSourcePostId] : [];
		const sourceAdults = adults.filter((room) => Number(room.sourcePostId || 0) === numericSourcePostId);
		const sourceChildren = children.filter((room) => Number(room.sourcePostId || 0) === numericSourcePostId);

		fees.forEach((fee) => {
			if (fee.isDeleted || !Array.isArray(fee.roomTypes) || fee.roomTypes.length === 0) {
				return;
			}

			const appliesToRoom = sourceRooms.some((room) =>
				fee.roomTypes.some((roomType) => parseInt(roomType.roomTypeID, 10) === parseInt(room.roomTypeID, 10))
			);

			if (!appliesToRoom) {
				return;
			}

			let feeValue = 0;

			switch (fee.amountType) {
				case 'fixed':
				case 'fixed_per_reservation':
					feeValue = parseFloat(fee.amount);
					break;
				case 'fixed_per_accomodation':
					sourceRooms.forEach((room) => {
						const matchesRoom = fee.roomTypes.some(
							(roomType) => parseInt(roomType.roomTypeID, 10) === parseInt(room.roomTypeID, 10)
						);

						if (matchesRoom) {
							feeValue += parseFloat(fee.amount) * room.quantity;
						}
					});
					break;
				case 'fixed_per_person': {
					const totalAdults = sourceAdults.reduce((sum, room) => sum + room.quantity, 0);
					const totalChildren = sourceChildren.reduce((sum, room) => sum + room.quantity, 0);
					feeValue = (totalAdults + totalChildren) * parseFloat(fee.amount);
					break;
				}
				case 'percentage': {
					const sourceSubtotal = sourceRooms.reduce((sum, room) => sum + Number(room.lineTotal || 0), 0);

					feeValue = sourceSubtotal * (parseFloat(fee.amount) / 100);
					break;
				}
				default:
					feeValue = 0;
			}

			feeValue = parseFloat(feeValue.toFixed(2));

			if (feeValue > 0) {
				appliedFees.push({
					name: fee.name,
					amountType: fee.amountType,
					value: feeValue,
					checkin,
					checkout,
					sourcePostId: numericSourcePostId,
				});
				totalFees += feeValue;
			}
		});
	});

	return {
		totalFees: parseFloat(totalFees.toFixed(2)),
		appliedFees,
	};
}

export function buildBookingSelectionKey(sourcePostId = 0, roomTypeId = '') {
	return `${Number.parseInt(sourcePostId, 10) || 0}-${String(roomTypeId || '')}`;
}

export function selectBookingRoomRate({ $, $roomsCart, $card, $button }) {
	const $form = $card.find('form.checkout-room').first();
	const $quantity = $card.find('.room-quantity-select').first();
	const roomType = String($card.data('room') || '');
	const roomName = $card.find('.room-info h3').text();
	const sourcePostId = Number.parseInt($form.find('input[name="sourcePostId"]').val(), 10) || 0;
	const selectionKey = buildBookingSelectionKey(sourcePostId, roomType);
	const quantity = Number.parseInt($quantity.val(), 10) || 1;
	const rateId = $button.data('rateid');
	const rateValue = Number($button.data('rate') || 0);
	let $container = $roomsCart.find(`.cart-room[data-selection-key="${selectionKey}"]`);

	if (!$form.length || !roomType || rateId === undefined) {
		return null;
	}

	$form.find('[name="roomRateID"]').val(rateId);
	$form.find('[name="totalPrice"]').val(rateValue.toLocaleString()).data('rate', rateValue);

	if ($container.length) {
		$container.empty();
	} else {
		$container = $(
			`<div class="cart-room" data-roomtype="${escapeHtml(roomType)}" data-source-post-id="${sourcePostId}" data-selection-key="${escapeHtml(selectionKey)}"><span><h4>${escapeHtml(roomName)}</h4><button type="button" class="remove-room-type">Remove</button></span></div>`
		);
		$roomsCart.append($container);
	}

	for (let index = 0; index < quantity; index += 1) {
		const $clone = $form.clone(true, true);
		$clone.attr('data-copy', index);
		$container.append($clone);
	}

	$card.find('.select-rate').prop('disabled', true).addClass('disabled');
	$quantity.prop('disabled', true).addClass('disabled');

	return {
		$container,
		$form,
		roomType,
		roomName,
		sourcePostId,
		selectionKey,
		quantity,
		rateId,
		rateValue,
	};
}

export function enableBookingRoomSelection($root, roomTypeId, sourcePostId = 0) {
	const $item = $root.find(`.room-card form [name="roomTypeID"][value="${roomTypeId}"]`).filter((_, input) => {
		const $form = getJQuery()(input).closest('form.checkout-room');
		const formSourcePostId = Number.parseInt($form.find('input[name="sourcePostId"]').val(), 10) || 0;

		return formSourcePostId === (Number.parseInt(sourcePostId, 10) || 0);
	}).first();

	if (!$item.length) {
		return;
	}

	$item.closest('.room-card').find('.select-rate').prop('disabled', false).removeClass('disabled');
	$item.closest('.room-card').find('.room-quantity-select').prop('disabled', false).removeClass('disabled');
}

export function refreshBookingTotals(runtime) {
	const { invoiceData, totalAll } = buildBookingInvoiceData(runtime.$, runtime.$roomsCart);
	const dateRange = runtime.getSelectedDateRange();

	if (!dateRange) {
		return null;
	}

	const feeMap = typeof runtime.getFeeMap === 'function' ? runtime.getFeeMap() : {};
	const { totalFees, appliedFees } = calculateBookingFees({
		invoiceData,
		totalAll,
		checkin: dateRange.checkin,
		checkout: dateRange.checkout,
		feeMap,
	});

	renderBookingBillCart(runtime.$billCart, runtime.$roomsCart, appliedFees, totalFees, totalAll);

	return {
		invoiceData,
		totalAll,
		totalFees,
		appliedFees,
	};
}

export function buildBookingInvoiceData($, $roomsCart) {
	let totalAll = 0;
	let currencyAll = '';
	const rooms = [];
	const adults = [];
	const children = [];

	$roomsCart.find('.cart-room').each((_, cartRoom) => {
		const $cartRoom = $(cartRoom);
		const roomTypeID = String($cartRoom.data('roomtype') || '');
		const sourcePostId = Number.parseInt($cartRoom.data('source-post-id'), 10) || 0;
		const selectionKey = String($cartRoom.data('selection-key') || buildBookingSelectionKey(sourcePostId, roomTypeID));
		const roomName = $cartRoom.find('h4').text();

		$cartRoom.find('form.checkout-room').each((__, form) => {
			const $form = $(form);
			const roomID = `${selectionKey}-${$form.data('copy')}`;
			const total = Number($form.find('[name="totalPrice"]').data('rate') || 0);
			const rateID = Number.parseInt($form.find('[name="roomRateID"]').val(), 10) || 0;
			const propertyID = String($form.find('[name="propertyID"]').val() || '');
			const currency = $form.find('small').text();
			const adultCount = Number.parseInt($form.find('.adults').val(), 10) || 0;
			const childCount = Number.parseInt($form.find('.children').val(), 10) || 0;

			totalAll += total;

			if (!currencyAll) {
				currencyAll = currency;
			}

			rooms.push({
				sourcePostId,
				propertyID,
				roomTypeID,
				roomName,
				roomID,
				selectionKey,
				lineTotal: total,
				quantity: 1,
				rateID,
			});

			if (adultCount > 0) {
				adults.push({
					sourcePostId,
					roomTypeID,
					roomID,
					quantity: adultCount,
				});
			}

			children.push({
				sourcePostId,
				roomTypeID,
				roomID,
				quantity: childCount,
			});
		});
	});

	return {
		invoiceData: {
			rooms,
			adults,
			children,
		},
		totalAll,
		currencyAll,
	};
}

export function resetBookingReservationState({
	$roomsCart,
	$goStep2,
	$billCart,
	$roomsInvoice,
	$reservationForm,
	placeholderText = BOOKING_REVIEW_PLACEHOLDER_TEXT,
	clearReservationFields = [],
}) {
	if ($roomsCart && $roomsCart.length) {
		$roomsCart.empty();
	}

	toggleBookingStepButton($goStep2, false);
	renderBookingBillCart($billCart, $roomsCart, [], 0, 0);

	if ($roomsInvoice && $roomsInvoice.length) {
		$roomsInvoice.html(`<p>${escapeHtml(placeholderText)}</p>`);
		$roomsInvoice.removeData('invoice').removeData('currency').removeData('total');
	}

	if ($reservationForm && $reservationForm.length && Array.isArray(clearReservationFields) && clearReservationFields.length > 0) {
		clearReservationFields.forEach((fieldName) => {
			$reservationForm.find(`input[name="${fieldName}"]`).val('');
		});
	}
}

export function setBookingFormLoading($formLeft, $formRight, isLoading) {
	[$formLeft, $formRight].forEach(($panel) => {
		if (!$panel || !$panel.length) {
			return;
		}

		$panel.toggleClass('is-loading', !!isLoading);
	});
}

export function setBookingReviewState({
	$reservationForm,
	$roomsInvoice,
	invoiceData,
	currencyLabel,
	totalAll,
	totalFees,
	extraFields = {},
}) {
	const grandTotal = totalAll + totalFees;

	$roomsInvoice.html(
		buildBookingInvoiceMarkup(invoiceData, {
			currencyLabel,
			subtotal: totalAll,
			totalFees,
			grandTotal,
		})
	);

	Object.entries(extraFields).forEach(([fieldName, value]) => {
		$reservationForm.find(`input[name="${fieldName}"]`).val(value || '');
	});

	$roomsInvoice.data('invoice', invoiceData);
	$roomsInvoice.data('currency', getBookingCurrencyCode(currencyLabel));
	$roomsInvoice.data('total', grandTotal);
}

export function serializeBookingReservationForm($reservationForm) {
	const booking = {};

	$reservationForm.serializeArray().forEach((field) => {
		booking[field.name] = field.value;
	});

	return booking;
}

export function buildCanonicalBookingRooms(invoiceData = {}) {
	const rooms = Array.isArray(invoiceData.rooms) ? invoiceData.rooms : [];
	const adults = Array.isArray(invoiceData.adults) ? invoiceData.adults : [];
	const children = Array.isArray(invoiceData.children) ? invoiceData.children : [];

	return rooms.map((room) => ({
		roomTypeId: String(room.roomTypeID || ''),
		roomName: String(room.roomName || ''),
		roomId: String(room.roomID || ''),
		quantity: Number.parseInt(room.quantity, 10) || 1,
		rateId: Number.parseInt(room.rateID, 10) || 0,
		adults: adults.find((item) => item.roomID === room.roomID)?.quantity || 0,
		children: children.find((item) => item.roomID === room.roomID)?.quantity || 0,
		propertyId: String(room.propertyID || ''),
		sourcePostId: Number.parseInt(room.sourcePostId, 10) || 0,
		selectionKey: String(room.selectionKey || ''),
		lineTotal: Number(room.lineTotal || 0),
	}));
}

export function buildCanonicalBookingSourceContext(invoiceData = {}, fallback = {}) {
	const rooms = Array.isArray(invoiceData.rooms) ? invoiceData.rooms : [];
	const primaryRoom = rooms[0] || {};
	const sourcePostIds = [...new Set(
		rooms
			.map((room) => Number.parseInt(room?.sourcePostId, 10) || 0)
			.filter((sourcePostId) => sourcePostId > 0)
	)];
	const propertyIds = [...new Set(
		rooms
			.map((room) => String(room?.propertyID || '').trim())
			.filter(Boolean)
	)];
	const fallbackSourcePostId = Number.parseInt(
		fallback.bookingSourcePostId || fallback.sourcePostId || 0,
		10
	) || 0;
	const fallbackPropertyId = String(fallback.propertyId || fallback.propertyID || '').trim();
	const sourcePostId = Number.parseInt(primaryRoom.sourcePostId, 10) || fallbackSourcePostId;
	const propertyId = String(primaryRoom.propertyID || fallbackPropertyId || '').trim();

	if (sourcePostId > 0 && sourcePostIds.length === 0) {
		sourcePostIds.push(sourcePostId);
	}

	if (propertyId && propertyIds.length === 0) {
		propertyIds.push(propertyId);
	}

	return {
		primaryRoom,
		sourcePostId,
		propertyId,
		sourcePostIds,
		propertyIds,
	};
}

export function getBookingReservationValidationMessage(invoiceData = {}, booking = {}) {
	const rooms = Array.isArray(invoiceData.rooms) ? invoiceData.rooms : [];
	const adults = Array.isArray(invoiceData.adults) ? invoiceData.adults : [];
	const children = Array.isArray(invoiceData.children) ? invoiceData.children : [];
	const sourceContext = buildCanonicalBookingSourceContext(invoiceData, {
		bookingSourcePostId: booking?.source?.bookingSourcePostId || '',
		propertyId: booking?.source?.propertyId || '',
	});

	if (!rooms.length) {
		return 'Select at least one room before continuing.';
	}

	if (!booking?.stay?.startDate || !booking?.stay?.endDate) {
		return 'Select a valid check-in and check-out date before continuing.';
	}

	if (!booking?.source?.propertyId || !booking?.source?.bookingSourcePostId) {
		return 'We could not resolve the selected booking source for this reservation.';
	}

	if (sourceContext.sourcePostIds.length > 1 || sourceContext.propertyIds.length > 1) {
		return 'Please complete one reservation per booking source before continuing.';
	}

	for (const room of rooms) {
		const roomId = String(room?.roomID || '');
		const roomTypeId = String(room?.roomTypeID || '');
		const rateId = Number.parseInt(room?.rateID, 10) || 0;
		const propertyId = String(room?.propertyID || '').trim();
		const sourcePostId = Number.parseInt(room?.sourcePostId, 10) || 0;
		const adultsRow = adults.find((item) => item.roomID === roomId);
		const childrenRow = children.find((item) => item.roomID === roomId);
		const adultCount = Number.parseInt(adultsRow?.quantity, 10) || 0;
		const childCount = Number.parseInt(childrenRow?.quantity, 10) || 0;

		if (!roomTypeId) {
			return 'We could not resolve one of the selected room types. Please select the room again.';
		}

		if (!rateId) {
			return 'Select a rate for each room before continuing.';
		}

		if (!propertyId || !sourcePostId) {
			return 'We could not resolve the selected booking source for this reservation.';
		}

		if (adultCount < 1 || (adultCount + childCount) < 1) {
			return 'Select at least one adult for each reserved room before continuing.';
		}
	}

	for (const room of Array.isArray(booking?.rooms) ? booking.rooms : []) {
		const adultCount = Number.parseInt(room?.adults, 10) || 0;
		const childCount = Number.parseInt(room?.children, 10) || 0;

		if (!room?.roomTypeId) {
			return 'We could not resolve one of the selected room types. Please select the room again.';
		}

		if (!(Number.parseInt(room?.rateId, 10) || 0)) {
			return 'Select a rate for each room before continuing.';
		}

		if (adultCount < 1 || (adultCount + childCount) < 1) {
			return 'Select at least one adult for each reserved room before continuing.';
		}
	}

	return '';
}

// Canonical booking data stays internal to the plugin. Cloudbeds field names
// are produced later by the dedicated backend serializer.
export function buildCanonicalBookingPayload({
	formBooking = {},
	invoiceData = {},
	currency = '',
	totalAll = 0,
	totalFees = 0,
	grandTotal = 0,
	extraBookingData = {},
} = {}) {
	return {
		schema: 'cbint.booking.v1',
		guest: {
			firstName: String(formBooking.guestFirstName || ''),
			lastName: String(formBooking.guestLastName || ''),
			email: String(formBooking.guestEmail || ''),
			gender: String(formBooking.guestGender || ''),
			country: String(formBooking.guestCountry || ''),
			zip: String(formBooking.guestZip || ''),
			phone: String(formBooking.guestPhone || ''),
		},
		stay: {
			startDate: String(formBooking.startDate || ''),
			endDate: String(formBooking.endDate || ''),
		},
		payment: {
			method: String(formBooking.paymentMethod || 'credit'),
			sendEmailConfirmation: String(formBooking.sendEmailConfirmation || ''),
		},
		source: {
			propertyId: String(formBooking.propertyID || extraBookingData.propertyId || ''),
			bookingSourcePostId: Number.parseInt(formBooking.bookingSourcePostId || extraBookingData.bookingSourcePostId, 10) || 0,
			sourceMode: String(extraBookingData.sourceMode || ''),
			sourceIds: normalizeSourceIds(extraBookingData.sourceIds || []),
		},
		pricing: {
			currency: String(currency || ''),
			subtotal: Number(totalAll || 0),
			totalFees: Number(totalFees || 0),
			grandTotal: Number(grandTotal || 0),
		},
		rooms: buildCanonicalBookingRooms(invoiceData),
	};
}

export function openPreparedCheckout({
	response,
	$formLeft,
	$formRight,
	$roomsInvoice,
	unavailableHtml = '<h2>Payment unavailable</h2><h3>We could not initialize Bold checkout. Please try again in a moment.</h3>',
}) {
	const checkoutData = response?.data?.checkout;

	if (!checkoutData || typeof window.BoldCheckout !== 'function') {
		setBookingFormLoading($formLeft, $formRight, false);
		$formRight.html(unavailableHtml);
		return false;
	}

	$roomsInvoice.data('paymentReference', response.data.reference_id);
	$roomsInvoice.data('paymentMerchantReference', response.data.merchant_reference || response.data.reference_id);
	$roomsInvoice.data('paymentOrderId', response.data.order_id || response.data.reference_id);
	$roomsInvoice.data('paymentTransaction', response.data.transaction_id);

	const checkout = new window.BoldCheckout({
		currency: checkoutData.currency,
		apiKey: checkoutData.apiKey,
		amount: checkoutData.amount,
		orderId: checkoutData.orderId,
		redirectionUrl: checkoutData.redirectionUrl,
		integritySignature: checkoutData.integritySignature,
	});

	setBookingFormLoading($formLeft, $formRight, false);
	$formRight.append('<p class="payment-pending-note">You will be redirected to Bold to complete your payment.</p>');
	checkout.open();

	return true;
}

export function showBookingSubmissionError($formRight, message = 'We could not prepare this booking.') {
	if ($formRight && $formRight.length) {
		$formRight.html(`<h3>${escapeHtml(message)}</h3>`);
	}
}

export function handleBookingRateSelection(runtime, event) {
	event.preventDefault();

	if (runtime.$roomsMain.length) {
		runtime.$('html, body').animate({ scrollTop: runtime.$roomsMain.offset().top - 124 }, 500);
	}

	const selection = selectBookingRoomRate({
		$: runtime.$,
		$roomsCart: runtime.$roomsCart,
		$card: runtime.$(event.currentTarget).closest('.room-card'),
		$button: runtime.$(event.currentTarget),
	});

	if (!selection) {
		return null;
	}

	toggleBookingStepButton(runtime.$goStep2, runtime.$roomsCart.children().length > 0);
	refreshBookingTotals(runtime);

	return selection;
}

export function handleBookingRoomRemoval(runtime, event) {
	const $cartRoom = runtime.$(event.currentTarget).closest('.cart-room');
	const roomTypeID = $cartRoom.data('roomtype');
	const sourcePostId = parseInt($cartRoom.data('source-post-id'), 10) || 0;

	enableBookingRoomSelection(runtime.$root, roomTypeID, sourcePostId);

	$cartRoom.remove();
	toggleBookingStepButton(runtime.$goStep2, runtime.$roomsCart.children().length > 0);
	refreshBookingTotals(runtime);
}

export function handleBookingGuestSelectionChange(runtime, event) {
	const $form = runtime.$(event.currentTarget).closest('.checkout-room');
	const dateRange = runtime.getSelectedDateRange();

	updateBookingGuestSelectors(runtime.$, $form);

	if (!dateRange) {
		return Promise.resolve(null);
	}

	return requestBookingRoomPrice(runtime.config, dateRange, $form).then((price) => {
		if (price !== null) {
			refreshBookingTotals(runtime);
		}

		return price;
	});
}

export function openBookingReviewStep(runtime, event, { buildReviewExtraFields = null } = {}) {
	event.preventDefault();
	showBookingReviewStep(runtime);

	if (runtime.$roomsCart.children().length === 0) {
		return null;
	}

	const { invoiceData, totalAll, currencyAll } = buildBookingInvoiceData(runtime.$, runtime.$roomsCart);
	const totalFees = Number(runtime.$billCart.data('totalFees') || 0);
	const extraFields = typeof buildReviewExtraFields === 'function'
		? buildReviewExtraFields({
			runtime,
			invoiceData,
			totalAll,
			currencyAll,
			totalFees,
		}) || {}
		: {};

	setBookingReviewState({
		$reservationForm: runtime.$reservationForm,
		$roomsInvoice: runtime.$roomsInvoice,
		invoiceData,
		currencyLabel: currencyAll,
		totalAll,
		totalFees,
		extraFields,
	});

	return {
		invoiceData,
		totalAll,
		currencyAll,
		totalFees,
	};
}

export function submitBookingReservationFlow(
	runtime,
	event,
	{
		buildReservationBookingData = null,
		resolveCheckoutPostId = null,
		validateReservationBooking = null,
	} = {}
) {
	event.preventDefault();
	setBookingFormLoading(runtime.$formLeft, runtime.$formRight, true);

	if (!runtime.$reservationForm[0].checkValidity()) {
		setBookingFormLoading(runtime.$formLeft, runtime.$formRight, false);
		runtime.$reservationForm[0].reportValidity();
		return;
	}

	const invoiceData = runtime.$roomsInvoice.data('invoice');
	const currency = runtime.$roomsInvoice.data('currency');
	const total = runtime.$roomsInvoice.data('total');
	const totalFees = Number(runtime.$billCart.data('totalFees') || 0);
	const bookingData = typeof buildReservationBookingData === 'function'
		? buildReservationBookingData({ runtime, invoiceData }) || {}
		: {};
	const formBooking = serializeBookingReservationForm(runtime.$reservationForm);
	const subtotal = Array.isArray(invoiceData?.rooms)
		? invoiceData.rooms.reduce((sum, room) => sum + Number(room.lineTotal || 0), 0)
		: 0;
	const booking = buildCanonicalBookingPayload({
		formBooking,
		invoiceData,
		currency,
		totalAll: subtotal,
		totalFees,
		grandTotal: Number(total || 0),
		extraBookingData: bookingData,
	});
	const reservationValidationError = typeof validateReservationBooking === 'function'
		? validateReservationBooking({ runtime, invoiceData, bookingData, booking }) || ''
		: '';
	const baseValidationError = getBookingReservationValidationMessage(invoiceData, booking);
	const combinedValidationError = baseValidationError || reservationValidationError;

	if (typeof combinedValidationError === 'string' && combinedValidationError.trim() !== '') {
		setBookingFormLoading(runtime.$formLeft, runtime.$formRight, false);
		showBookingSubmissionError(runtime.$formRight, combinedValidationError.trim());
		return;
	}
	const postId = typeof resolveCheckoutPostId === 'function'
		? resolveCheckoutPostId({ runtime, invoiceData, bookingData, booking })
		: Number(runtime.config.id || runtime.config.post_id || 0);

	request({
		type: 'POST',
		data: buildPrepareBoldCheckoutRequestData({
			postId,
			currency,
			total,
			booking,
		}),
	})
		.done((response) => {
			openPreparedCheckout({
				response,
				$formLeft: runtime.$formLeft,
				$formRight: runtime.$formRight,
				$roomsInvoice: runtime.$roomsInvoice,
			});
		})
		.fail((jqXHR) => {
			setBookingFormLoading(runtime.$formLeft, runtime.$formRight, false);
			const message = jqXHR?.responseJSON?.data?.message || 'We could not prepare this booking.';
			showBookingSubmissionError(runtime.$formRight, message);
		});
}

export function bindSharedBookingFlow(
	runtime,
	{
		buildReviewExtraFields = null,
		buildReservationBookingData = null,
		resolveCheckoutPostId = null,
		validateReservationBooking = null,
	} = {}
) {
	runtime.$root.on('click', '.room-description-btn', (event) => {
		openBookingRoomDetails(runtime, event);
	});

	runtime.$root.on('click', '.room-modal-close', () => {
		closeBookingModal({
			$root: runtime.$root,
			$roomModal: runtime.$roomModal,
			$roomModalBody: runtime.$roomModalBody,
		});
	});

	runtime.$roomModal.on('click', (event) => {
		if (event.target === runtime.$roomModal[0]) {
			closeBookingModal({
				$root: runtime.$root,
				$roomModal: runtime.$roomModal,
				$roomModalBody: runtime.$roomModalBody,
			});
		}
	});

	runtime.$root.on('click', '.select-rate', (event) => {
		handleBookingRateSelection(runtime, event);
	});

	runtime.$root.on('click', '.remove-room-type', (event) => {
		handleBookingRoomRemoval(runtime, event);
	});

	runtime.$root.on('change', '.checkout-room select.adults, .checkout-room select.children', (event) => {
		handleBookingGuestSelectionChange(runtime, event);
	});

	runtime.$goStep2.on('click', (event) => {
		openBookingReviewStep(runtime, event, {
			buildReviewExtraFields,
		});
	});

	runtime.$backStep1.on('click', (event) => {
		event.preventDefault();
		hideBookingReviewStep(runtime);
	});

	runtime.$reservationForm.on('submit', (event) => {
		submitBookingReservationFlow(runtime, event, {
			buildReservationBookingData,
			resolveCheckoutPostId,
			validateReservationBooking,
		});
	});
}

export function buildPrepareBoldCheckoutRequestData({ postId = 0, currency = '', total = 0, booking = {}, currentUrl = window.location.href } = {}) {
	return {
		action: 'prepare_bold_checkout',
		current_url: currentUrl,
		currency,
		total,
		checkin: booking?.stay?.startDate || booking.startDate || '',
		checkout: booking?.stay?.endDate || booking.endDate || '',
		postid: postId,
		booking: JSON.stringify(booking),
	};
}

export function buildBookingSourceHandoffUrl({ baseUrl = '', sourceId = 0, propertyId = '', roomTypeId = '', checkin = '', checkout = '' } = {}) {
	if (!baseUrl || !sourceId) {
		return '';
	}

	const url = new URL(baseUrl, window.location.origin);

	url.searchParams.set('cbint_booking_source', sourceId);

	if (propertyId) {
		url.searchParams.set('cbint_booking_property', propertyId);
	}

	if (roomTypeId) {
		url.searchParams.set('cbint_room_type', roomTypeId);
	}

	if (checkin) {
		url.searchParams.set('checkin', checkin);
	}

	if (checkout) {
		url.searchParams.set('checkout', checkout);
	}

	return url.toString();
}

export function buildBookingFeesRequestData(config) {
	return {
		action: 'tax_and_fee',
		id: config.id,
		postid: config.post_id || config.id,
		key: config.key,
		property: config.property,
	};
}

export function buildBookingAvailabilityRequestData(config, dateRange, extra = {}) {
	return {
		action: 'get_available_room_types',
		current_url: window.location.href,
		checkin: dateRange.checkin,
		checkout: dateRange.checkout,
		key: config.key,
		property: config.property,
		id: config.id,
		...extra,
	};
}

export function buildBookingPricingRequestData(config, dateRange, extra = {}) {
	return {
		action: 'get_room_pricing',
		current_url: window.location.href,
		checkin: dateRange.checkin,
		checkout: dateRange.checkout,
		key: config.key,
		property: config.property,
		id: config.id,
		...extra,
	};
}

export function buildDirectoryAvailabilityRequestData(config, dateRange, extra = {}) {
	return {
		action: 'get_available_room_types_directory',
		checkin: dateRange.checkin,
		checkout: dateRange.checkout,
		source_ids: normalizeSourceIds(config.source_ids),
		...extra,
	};
}

export function buildBookingRoomTemplateRequestData(postId, currency, room, renderOptions = {}) {
	return {
		action: 'render_room_template',
		id: postId,
		currency,
		room,
		render_options: renderOptions,
	};
}

export function buildBookingDirectoryRoomCardRequestData(item, options = {}) {
	return {
		action: 'render_booking_directory_room_card',
		item,
		args: options,
	};
}

export function requestBookingRoomPrice(config, dateRange, $form) {
	if (!$form || !$form.length || !dateRange) {
		return Promise.resolve(null);
	}

	const sourcePostId = Number.parseInt($form.find('input[name="sourcePostId"]').val(), 10) || 0;
	const propertyId = String($form.find('input[name="propertyID"]').val() || config.property || '');
	const roomType = String($form.find('input[name="roomTypeID"]').val() || '');
	const roomRate = String($form.find('input[name="roomRateID"]').val() || '');
	const adults = $form.find('.adults').val();
	const children = $form.find('.children').val();
	const requestConfig = {
		...config,
		id: sourcePostId || config.id,
		post_id: sourcePostId || config.post_id || config.id,
		property: propertyId,
	};

	return request({
		data: buildBookingPricingRequestData(requestConfig, dateRange, {
			id: requestConfig.id,
			postid: requestConfig.post_id,
			property: propertyId,
			room: roomType,
			rate: roomRate,
			adults,
			children,
		}),
	}).then((response) => {
		const price = response?.data?.[0]?.totalRate;

		if (price !== undefined) {
			$form.find('.price').val(price).data('rate', price);
			return price;
		}

		return null;
	});
}

export function requestBookingFees(config) {
	const hasSourceCredentials = !!config.key && !!config.property;
	const hasSourceReference = !!config.id || !!config.post_id;

	if (!hasSourceCredentials && !hasSourceReference) {
		return Promise.resolve([]);
	}

	return request({
		data: buildBookingFeesRequestData(config),
	}).then((fees) => (Array.isArray(fees) ? fees : []));
}
