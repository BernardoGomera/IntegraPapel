const state = { products: [], cart: new Map(), category: "Todo", search: "" };
const currency = new Intl.NumberFormat("es-DO", {
  style: "currency",
  currency: "DOP",
  maximumFractionDigits: 0
});

const productGrid = document.querySelector("#product-grid");
const cartCount = document.querySelector("#cart-count");
const drawerCount = document.querySelector("#drawer-count");
const cartItems = document.querySelector("#cart-items");
const cartTotal = document.querySelector("#cart-total");

function formatPrice(value) {
  return currency.format(value).replace("DOP", "RD$").replace(/\s/g, "");
}

function productImage(product, width = 560) {
  return `https://images.unsplash.com/${product.image}?auto=format&fit=crop&w=${width}&q=80`;
}

async function loadProducts() {
  const params = new URLSearchParams();
  if (state.category !== "Todo") params.set("category", state.category);
  if (state.search) params.set("search", state.search);
  try {
    const response = await fetch(`/api/products?${params}`);
    if (!response.ok) throw new Error("No pudimos cargar el catálogo.");
    state.products = await response.json();
    renderProducts(state.products);
  } catch (error) {
    productGrid.innerHTML = `<div class="col-12 empty-products">${error.message} Revisa tu conexión e inténtalo otra vez.</div>`;
  }
}

function renderProducts(products) {
  if (!products.length) {
    productGrid.innerHTML = '<div class="col-12 empty-products">No encontramos eso por aquí. Prueba con otra búsqueda. ✨</div>';
    return;
  }

  productGrid.innerHTML = products.map(product => `
    <article class="col-6 col-lg-3">
      <div class="product-card">
        <div class="product-image-wrap">
          <img class="product-image" src="${productImage(product)}" alt="${product.Name ?? product.name}" loading="lazy">
          <span class="product-badge">${product.Badge ?? product.badge}</span>
          <button class="add-button" data-add="${product.Id ?? product.id}" aria-label="Agregar ${product.Name ?? product.name} al carrito"><i class="bi bi-plus-lg"></i></button>
        </div>
        <div class="product-meta"><h3>${product.Name ?? product.name}</h3><span class="product-price">${formatPrice(product.Price ?? product.price)}</span></div>
        <p class="product-description">${product.Description ?? product.description}</p>
      </div>
    </article>`).join("");
}

function renderCart() {
  const entries = [...state.cart.values()];
  const quantity = entries.reduce((sum, item) => sum + item.quantity, 0);
  const total = entries.reduce((sum, item) => sum + item.quantity * (item.Price ?? item.price), 0);
  cartCount.textContent = quantity;
  drawerCount.textContent = `(${quantity})`;
  cartTotal.textContent = formatPrice(total);
  document.querySelector("#checkout-total").textContent = formatPrice(total);
  document.querySelector("#checkout-button").disabled = quantity === 0;

  if (!entries.length) {
    cartItems.innerHTML = '<div class="cart-empty"><i class="bi bi-bag-heart"></i>Tu carrito está esperando algo bonito.</div>';
    return;
  }

  cartItems.innerHTML = entries.map(item => `
    <div class="cart-row">
      <img src="${productImage(item, 160)}" alt="">
      <div>
        <h3>${item.Name ?? item.name}</h3>
        <p>${formatPrice(item.Price ?? item.price)} c/u</p>
        <div class="quantity-control">
          <button data-quantity="${item.Id ?? item.id}" data-change="-1" aria-label="Quitar una unidad">−</button>
          <span>${item.quantity}</span>
          <button data-quantity="${item.Id ?? item.id}" data-change="1" aria-label="Agregar una unidad">+</button>
        </div>
      </div>
      <button class="remove-item" data-remove="${item.Id ?? item.id}" aria-label="Eliminar producto"><i class="bi bi-trash3"></i></button>
    </div>`).join("");
}

function showToast(message) {
  document.querySelector("#toast-message").textContent = message;
  bootstrap.Toast.getOrCreateInstance(document.querySelector("#store-toast"), { delay: 2200 }).show();
}

productGrid.addEventListener("click", event => {
  const button = event.target.closest("[data-add]");
  if (!button) return;
  const product = state.products.find(item => (item.Id ?? item.id) === Number(button.dataset.add));
  if (!product) return;
  const id = product.Id ?? product.id;
  const existing = state.cart.get(id);
  state.cart.set(id, { ...product, quantity: Math.min((existing?.quantity ?? 0) + 1, 20) });
  renderCart();
  showToast(`${product.Name ?? product.name} agregado a tu carrito.`);
});

cartItems.addEventListener("click", event => {
  const remove = event.target.closest("[data-remove]");
  const change = event.target.closest("[data-quantity]");
  if (remove) state.cart.delete(Number(remove.dataset.remove));
  if (change) {
    const id = Number(change.dataset.quantity);
    const item = state.cart.get(id);
    if (item) {
      item.quantity = Math.min(20, item.quantity + Number(change.dataset.change));
      if (item.quantity <= 0) state.cart.delete(id);
    }
  }
  renderCart();
});

document.querySelectorAll(".category-chip").forEach(button => {
  button.addEventListener("click", () => {
    document.querySelector(".category-chip.active")?.classList.remove("active");
    button.classList.add("active");
    state.category = button.dataset.category;
    loadProducts();
  });
});

let searchTimer;
document.querySelector("#product-search").addEventListener("input", event => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    state.search = event.target.value.trim();
    loadProducts();
  }, 250);
});

document.querySelector("#checkout-button").addEventListener("click", () => {
  if (!state.cart.size) return;
  bootstrap.Offcanvas.getOrCreateInstance(document.querySelector("#cartPanel")).hide();
  bootstrap.Modal.getOrCreateInstance(document.querySelector("#checkoutModal")).show();
});

document.querySelector("#checkout-form").addEventListener("submit", async event => {
  event.preventDefault();
  const form = event.currentTarget;
  if (!form.reportValidity()) return;
  const button = document.querySelector("#submit-order");
  const feedback = document.querySelector("#checkout-feedback");
  button.disabled = true;
  feedback.classList.remove("error");
  feedback.textContent = "Estamos preparando tu pedido…";

  try {
    const formData = new FormData(form);
    const response = await fetch("/api/orders", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        customerName: formData.get("customerName"),
        email: formData.get("email"),
        address: formData.get("address"),
        items: [...state.cart.values()].map(item => ({
          productId: item.Id ?? item.id,
          quantity: item.quantity
        }))
      })
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.message || "No pudimos confirmar el pedido.");

    feedback.textContent = `¡Pedido confirmado! Tu número es ${result.id}.`;
    state.cart.clear();
    renderCart();
    form.reset();
    showToast(`¡Gracias por tu pedido, ${result.customerName}!`);
    window.setTimeout(() => bootstrap.Modal.getOrCreateInstance(document.querySelector("#checkoutModal")).hide(), 2200);
  } catch (error) {
    feedback.textContent = error.message || "Ocurrió un error. Inténtalo otra vez.";
    feedback.classList.add("error");
  } finally {
    button.disabled = false;
  }
});

renderCart();
loadProducts();
