export function getJQuery() {
	return window.jQuery || window.$;
}

export function getRuntimeConfig() {
	return window.cbint_runtime || {};
}

export function request(options = {}) {
	const $ = getJQuery();
	const runtime = getRuntimeConfig();

	return $.ajax({
		url: runtime.ajax_url || '',
		type: 'GET',
		dataType: 'json',
		...options,
	});
}

export function getUrlParam(name) {
	return new URLSearchParams(window.location.search).get(name);
}

export function updateUrlParams(params = {}) {
	const url = new URL(window.location.href);

	Object.entries(params).forEach(([key, value]) => {
		if (value === null || value === undefined || value === '') {
			url.searchParams.delete(key);
			return;
		}

		url.searchParams.set(key, value);
	});

	window.history.replaceState({}, '', url.toString());
}

export function parseRangeValue(value) {
	return String(value || '')
		.split(' to ')
		.map((part) => part.trim())
		.filter(Boolean);
}

export function normalizeRoomCollection(property = {}) {
	const groupedRooms = {};
	const rooms = Array.isArray(property.propertyRooms) ? property.propertyRooms : [];

	rooms.forEach((room) => {
		if (!groupedRooms[room.roomTypeID]) {
			groupedRooms[room.roomTypeID] = {
				...room,
				rates: [],
			};
		}

		groupedRooms[room.roomTypeID].rates.push({
			roomRateID: room.roomRateID,
			roomRate: room.roomRate,
			ratePlanNamePublic: room.ratePlanNamePublic,
			derivedType: room.derivedType,
			derivedValue: room.derivedValue,
		});
	});

	return Object.values(groupedRooms);
}

export function escapeHtml(value) {
	return String(value === null || value === undefined ? '' : value)
		.replace(/&/g, '&amp;')
		.replace(/</g, '&lt;')
		.replace(/>/g, '&gt;')
		.replace(/"/g, '&quot;')
		.replace(/'/g, '&#039;');
}

export function formatNumber(value) {
	const number = Number(value || 0);

	if (Number.isNaN(number)) {
		return '0';
	}

	return number.toLocaleString();
}

export function readElementConfig($element) {
	const raw = $element.attr('data-config');

	if (!raw) {
		return {};
	}

	try {
		return JSON.parse(raw);
	} catch (error) {
		return {};
	}
}

export function createSingleStateCard(message) {
	return `<div class="room-card"><h3>${escapeHtml(message)}</h3></div>`;
}

export function collectResponseErrors(response) {
	if (!response || !Array.isArray(response.errors)) {
		return [];
	}

	return response.errors
		.map((error) => {
			if (!error || typeof error !== 'object') {
				return '';
			}

			return error.message || '';
		})
		.filter(Boolean);
}
