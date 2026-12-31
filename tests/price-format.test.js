'use strict';

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const source = fs.readFileSync(
	path.join(__dirname, '..', 'assets/js/combination-table.js'),
	'utf8'
);
const start = source.indexOf('function formatPrice(value) {');
assert.notEqual(start, -1, 'formatPrice() must exist in the frontend script.');

const end = source.indexOf('\n\t}', start);
assert.notEqual(end, -1, 'formatPrice() must have a closing function block.');

const formatPriceSource = source.slice(start, end + '\n\t}'.length);
const createFormatter = new Function(
	'window',
	'return (' + formatPriceSource + ');'
);

function format(settings, value) {
	return createFormatter({ ttpctPriceFormat: settings })(value);
}

assert.equal(
	format(
		{ decimals: 0, decimalSeparator: '.', thousandSeparator: ',' },
		1234.56
	),
	'1,235',
	'Zero decimal places must follow WooCommerce settings.'
);

assert.equal(
	format(
		{ decimals: 2, decimalSeparator: '.', thousandSeparator: ',' },
		1234.56
	),
	'1,234.56',
	'Two decimal places and standard separators must be respected.'
);

assert.equal(
	format(
		{ decimals: 3, decimalSeparator: ',', thousandSeparator: '.' },
		1234.56
	),
	'1.234,560',
	'Three decimal places and locale-specific separators must be respected.'
);

assert.equal(
	format(
		{ decimals: 2, decimalSeparator: '.', thousandSeparator: '' },
		1234.56
	),
	'1234.56',
	'An explicitly empty thousands separator must not fall back to a comma.'
);

console.log('TTPCT_PRICE_FORMAT_TEST: PASS');
