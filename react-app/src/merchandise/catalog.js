// Let's Play Indonesia — Goodie Center merchandise catalog.
// Display data only. Laravel must independently validate item IDs and prices.
export const GOODIE_MERCHANDISE = [
  { id: 'merch-kaos', name: 'Kaos', price: 3500, currency: 'attendance', tier: 'special' },
  { id: 'merch-tote-bag', name: 'Tote Bag', price: 3000, currency: 'attendance', tier: 'common' },
  { id: 'merch-kalender', name: 'Kalender', price: 2500, currency: 'attendance', tier: 'common' },
  { id: 'merch-mug', name: 'Mug', price: 2150, currency: 'attendance', tier: 'common' },
  { id: 'merch-tumbler', name: 'Tumbler', price: 1800, currency: 'attendance', tier: 'common' },
  { id: 'merch-ganci-akrilik', name: 'Ganci Akrilik', price: 1450, currency: 'attendance', tier: 'common' },
  { id: 'merch-pin-brooch', name: 'Pin / Brooch', price: 1200, currency: 'attendance', tier: 'common' },
  { id: 'merch-sticker-pack', name: 'Sticker Pack / Satuan', price: 1000, currency: 'attendance', tier: 'common' },
];

export const GOODIE_MERCHANDISE_BY_ID = Object.fromEntries(
  GOODIE_MERCHANDISE.map((item) => [item.id, item]),
);
