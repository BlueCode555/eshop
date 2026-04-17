//script contact 
function toggleMenu(){
    document.getElementById('navLinks').classList.toggle('show');
}

// Feedback et reset
document.getElementById('contactForm').addEventListener('submit', function(e){
    e.preventDefault();
    const feedback = document.getElementById('formFeedback');
    feedback.style.color='green';
    feedback.textContent='Message envoyé avec succès !';
    this.reset();
});

document.getElementById('resetBtn').addEventListener('click', function(){
    document.getElementById('contactForm').reset();
    document.getElementById('formFeedback').textContent='';
});

//script page panier

// 🛒 Animation panier sécurisée
function animateCart() {
    const cartIcon = document.querySelector('.fa-cart-shopping');
    if (cartIcon) {
        cartIcon.classList.add('shake');
        setTimeout(() => cartIcon.classList.remove('shake'), 500);
    }
}

// 🔄 Mise à jour quantité
document.querySelectorAll('.qty-input').forEach(input => {
    input.addEventListener('change', function () {
        const key = this.dataset.key;
        const qty = parseInt(this.value);

        fetch('panier_action.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: `update_key=${key}&update_qty=${qty}`
        })
        .then(() => {
            animateCart();
            location.reload();
        });
    });
}); // ✅ fermeture correcte

// 🔙 Undo (annuler ajout)
function undoAdd(btn) {
    const form = btn.closest('form');
    const key = form.querySelector('[name="delete_key"]').value;

    fetch('panier_action.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: `undo_key=${key}`
    })
    .then(() => {
        animateCart();
        location.reload();
    });
}


//script page categorie

function toggleMenu(){
    document.getElementById("navLinks").classList.toggle("show");
}

function addToCart(id, btn){
    fetch("panier.php?action=add&id=" + id)
    .then(() => {
        btn.innerHTML = "✔ Ajouté";
        btn.classList.add("disabled");
        btn.disabled = true;

        let count = document.getElementById("cart-count");
        count.innerText = parseInt(count.innerText) + 1;
    });
}

function toggleMenu(){
    document.getElementById("navLinks").classList.toggle("show");
}

// 🔔 NOTIFICATION
function showToast(message){
    const toast = document.getElementById("toast");
    toast.innerText = message;
    toast.classList.add("show");

    setTimeout(()=>{
        toast.classList.remove("show");
    }, 2500);
}

// 🛒 ANIMATION PANIER
function animateCart(){
    const cart = document.querySelector(".cart-icon");
    if(cart){
        cart.classList.add("cart-animate");
        setTimeout(()=>cart.classList.remove("cart-animate"),400);
    }
}

// 🛒 AJOUT PANIER (SANS RELOAD)
function addToCart(id, btn){
    fetch("panier.php?action=add&id=" + id)
    .then(() => {

        btn.innerHTML = "✔ Ajouté";
        btn.classList.add("disabled");
        btn.disabled = true;

        let count = document.getElementById("cart-count");
        count.innerText = parseInt(count.innerText) + 1;

        animateCart();
        showToast("Produit ajouté au panier 🛒");
    });
}

// ❤️ FAVORIS
function toggleFavorite(icon, id){

    icon.classList.toggle("active");

    fetch("favoris.php?action=toggle&id=" + id);

    if(icon.classList.contains("active")){
        showToast("Ajouté aux favoris ❤️");
    } else {
        showToast("Retiré des favoris ❌");
    }
}