import PriceTableFieldtype from './components/fieldtypes/PriceTable.vue';

Statamic.booting(() => {
  Statamic.$components.register('bidright_price_table-fieldtype', PriceTableFieldtype);
});
