document.querySelectorAll('.tab-button').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('.tab-button').forEach(b => b.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));

        btn.classList.add('active');
        document.getElementById(btn.dataset.tab).classList.add('active');
    });

    const serverForm = document.querySelector('.server-form');
    if (serverForm) {
        serverForm.addEventListener('submit', function(e) {
            if (!confirm('Czy na pewno chcesz kupić tę usługę?')) {
                e.preventDefault();
            }
        });
    }
});

function updatePrice() {
    const days = parseInt(document.getElementById('days').value);
    const service = document.getElementById('service').value;
    const pricePerDay = service === 'vip' ? 0.20 : 0.22;
    const totalPrice = (pricePerDay * days).toFixed(2);
    
    document.getElementById('daysValue').textContent = days;
    document.getElementById('price').textContent = totalPrice;
}

document.addEventListener('DOMContentLoaded', function() {
    updatePrice();
    
    document.getElementById('service').addEventListener('change', updatePrice);
    
    document.querySelectorAll('.tab-button').forEach(button => {
        button.addEventListener('click', function() {
            document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            
            this.classList.add('active');
            document.getElementById(this.dataset.tab).classList.add('active');
        });
    });
});

document.getElementById('days').addEventListener('input', updatePrice);
document.getElementById('service').addEventListener('change', updatePrice);
window.addEventListener('load', updatePrice);
