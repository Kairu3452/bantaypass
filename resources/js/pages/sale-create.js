// Live summary on the Record Sale page. The server re-checks stock in a
// database transaction; this is only a hint for the staff member.
const form = document.querySelector('[data-sale-form]');
const product = form.querySelector('#product_id');
const quantity = form.querySelector('#quantity');
const $ = (name) => form.querySelector(`[data-summary-${name}]`);
const peso = (n) => '₱' + n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function update() {
    const option = product.selectedOptions[0];
    const qty = Math.max(0, parseInt(quantity.value, 10) || 0);

    if (!option || !option.value) {
        ['price', 'stock', 'after', 'hours'].forEach((k) => ($(k).textContent = '—'));
        $('total').textContent = peso(0);
        $('warning').classList.add('hidden');
        $('image').classList.add('hidden');
        $('placeholder').classList.remove('hidden');
        return;
    }

    const price = parseFloat(option.dataset.price);
    const stock = parseInt(option.dataset.stock, 10);
    const over = qty > stock;

    $('price').textContent = peso(price);
    $('stock').textContent = `${stock} slot${stock === 1 ? '' : 's'}`;
    $('after').textContent = over ? 'Not enough stock' : `${stock - qty}`;
    $('after').classList.toggle('text-rose-600', over);
    $('hours').textContent = `${option.dataset.hours} hours`;
    $('total').textContent = peso(price * qty);
    $('warning').classList.toggle('hidden', !over);

    if (option.dataset.image) {
        $('image').src = option.dataset.image;
        $('image').classList.remove('hidden');
        $('placeholder').classList.add('hidden');
    } else {
        $('image').classList.add('hidden');
        $('placeholder').classList.remove('hidden');
    }
}

product.addEventListener('change', update);
quantity.addEventListener('input', update);
update();
