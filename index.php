<?php
require_once 'db.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$whereClause = '';
$params = [];

if (!empty($search)) {
    $whereClause = "WHERE name LIKE :search";
    $params[':search'] = '%' . $search . '%';
}

try {
    $db = getDB();
    $sql = "SELECT * FROM products " . $whereClause . " ORDER BY created_at DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $dbProducts = $stmt->fetchAll();
} catch (PDOException $e) {
    $dbProducts = []; 
}

function parseSpecs($description) {
    if (empty($description)) {
        return ['Sản phẩm chất lượng cao'];
    }
    $specs = preg_split('/[\n\r,\.]+/', $description);
    $specs = array_filter(array_map('trim', $specs));
    $specs = array_filter($specs, function($s) { return !empty($s) && strlen($s) > 3; });
    if (empty($specs)) {
        return [$description];
    }
    return array_slice($specs, 0, 3); 
}

$products = [];
foreach ($dbProducts as $p) {
    $products[] = [
        'id' => 'product-' . $p['id'], 
        'db_id' => $p['id'],           
        'name' => $p['name'],
        'price' => (float)$p['price'],
        'image' => !empty($p['image']) ? './images/' . $p['image'] : './images/hinh0.0.png',
        'sizes' => ['S', 'M', 'L'], 
        'specs' => parseSpecs($p['description'])
    ];
}

$productsJson = json_encode([
    [
        'id' => 'dresses',
        'name' => 'Dresses',
        'products' => $products
    ]
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emvies - Cửa Hàng Thời Trang</title>
    <link href="https://fonts.googleapis.com/css?family=Inter&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="./css/main.css" rel="stylesheet" />
</head>

<body>

    <div class="main-container">

        <div class="header-logo"></div>

        <form method="GET" action="index.php" style="position: absolute; top: 60px; left: 500px; z-index: 10; display: flex; align-items: center;">
            <input type="text" name="search" class="search-input" placeholder="Tìm kiếm sản phẩm..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="search-btn">
                <i class="fa-solid fa-magnifying-glass"></i>
            </button>
        </form>

        <div class="icon-contact"></div>

        <div class="icon-wishlist" title="Yêu thích"></div>

        <div class="icon-cart" title="Giỏ hàng"></div>

        <div class="hero-slider" id="heroSlider">
            <div class="slider-track">
                <div class="slide" style="background-image: url('./images/banner1.png');"></div>
                <div class="slide" style="background-image: url('./images/banner1.2.png');"></div>
                <div class="slide" style="background-image: url('./images/banner1.3.png');"></div>
            </div>
            <button class="slider-btn prev" aria-label="Xem banner trước">&#10094;</button>
            <button class="slider-btn next" aria-label="Xem banner tiếp">&#10095;</button>
            <div class="slider-dots">
                <button class="dot active" data-slide="0" aria-label="Banner 1"></button>
                <button class="dot" data-slide="1" aria-label="Banner 2"></button>
                <button class="dot" data-slide="2" aria-label="Banner 3"></button>
            </div>
        </div>

        <section class="catalog">
            <header class="catalog-header">
                <h2 class="catalog-title">Dresses</h2>
            </header>
            <div class="product-grid" id="productGrid"></div>
        </section>

        <div class="modal" id="productModal" aria-hidden="true">
            <div class="modal-content">
                <button class="modal-close" data-close="productModal" aria-label="Đóng">&times;</button>
                <div class="modal-body">
                    <div class="modal-media" id="modalMedia"></div>
                    <div class="modal-info">
                        <h3 id="modalName"></h3>
                        <p class="modal-price" id="modalPrice"></p>
                        <div class="modal-sizes">
                            <h4>Size</h4>
                            <div id="modalSizes" class="size-list"></div>
                        </div>
                        <div class="modal-specs">
                            <h4>Chi tiết</h4>
                            <ul id="modalSpecs"></ul>
                        </div>
                        <div class="modal-actions">
                            <button class="btn primary" id="modalAddCart">Thêm vào giỏ</button>
                            <button class="btn ghost" id="modalAddWish">Yêu thích</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="drawer" id="wishlistDrawer" aria-hidden="true">
            <div class="drawer-header">
                <h3>Yêu thích</h3>
                <button class="drawer-close" data-close="wishlistDrawer" aria-label="Đóng">&times;</button>
            </div>
            <div class="drawer-body" id="wishlistItems"></div>
        </div>

        <div class="drawer" id="cartDrawer" aria-hidden="true">
            <div class="drawer-header">
                <h3>Giỏ hàng</h3>
                <button class="drawer-close" data-close="cartDrawer" aria-label="Đóng">&times;</button>
            </div>
            <div class="drawer-body" id="cartItems"></div>
            <div class="drawer-footer">
                <div class="cart-total">
                    <span>Tổng cộng</span>
                    <strong id="cartTotal">0 VNĐ</strong>
                </div>
                <button class="btn primary full">Thanh toán</button>
            </div>
        </div>

    </div>

    <script>
        (function () {
            const slider = document.getElementById('heroSlider');
            const track = slider.querySelector('.slider-track');
            const slides = Array.from(slider.querySelectorAll('.slide'));
            const dots = Array.from(slider.querySelectorAll('.dot'));
            const prevBtn = slider.querySelector('.slider-btn.prev');
            const nextBtn = slider.querySelector('.slider-btn.next');

            let current = 0;
            const slideCount = slides.length;
            const intervalMs = 5000;
            let autoTimer;

            const goToSlide = (index) => {
                current = (index + slideCount) % slideCount;
                track.style.transform = `translateX(-${current * 100}%)`;
                dots.forEach((dot, dotIndex) => dot.classList.toggle('active', dotIndex === current));
            };

            const stopAuto = () => {
                if (autoTimer) {
                    clearInterval(autoTimer);
                    autoTimer = null;
                }
            };

            const startAuto = () => {
                stopAuto();
                autoTimer = setInterval(() => {
                    goToSlide(current + 1);
                }, intervalMs);
            };

            prevBtn.addEventListener('click', () => {
                goToSlide(current - 1);
                startAuto();
            });

            nextBtn.addEventListener('click', () => {
                goToSlide(current + 1);
                startAuto();
            });

            dots.forEach((dot) => {
                dot.addEventListener('click', () => {
                    const target = Number(dot.dataset.slide);
                    goToSlide(target);
                    startAuto();
                });
            });

            slider.addEventListener('mouseenter', stopAuto);
            slider.addEventListener('mouseleave', startAuto);

            goToSlide(0);
            startAuto();

            const currency = (value) => `${value.toLocaleString('vi-VN')} VNĐ`;

            const categories = <?php echo $productsJson; ?>;

            const productGrid = document.getElementById('productGrid');
            const wishlistDrawer = document.getElementById('wishlistDrawer');
            const cartDrawer = document.getElementById('cartDrawer');
            const wishlistItemsEl = document.getElementById('wishlistItems');
            const cartItemsEl = document.getElementById('cartItems');
            const cartTotalEl = document.getElementById('cartTotal');

            const productModal = document.getElementById('productModal');
            const modalMedia = document.getElementById('modalMedia');
            const modalName = document.getElementById('modalName');
            const modalPrice = document.getElementById('modalPrice');
            const modalSizes = document.getElementById('modalSizes');
            const modalSpecs = document.getElementById('modalSpecs');
            const modalAddCart = document.getElementById('modalAddCart');
            const modalAddWish = document.getElementById('modalAddWish');

            let wishlist = JSON.parse(localStorage.getItem('myWishlist')) || [];
            let cart = JSON.parse(localStorage.getItem('myShoppingCart')) || [];
            let currentProduct = null;

            const saveCart = () => {
                localStorage.setItem('myShoppingCart', JSON.stringify(cart));
            };

            const saveWishlist = () => {
                localStorage.setItem('myWishlist', JSON.stringify(wishlist));
            };

            const renderProducts = (categoryId) => {
                const category = categories.find((c) => c.id === categoryId);
                if (!category) return;
                productGrid.innerHTML = '';
                category.products.forEach((product) => {
                    const card = document.createElement('div');
                    card.className = 'product-card';
                    card.innerHTML = `
                        <div class="product-thumb" style="background-image: url('${product.image}')" data-id="${product.id}"></div>
                        <div class="product-meta">
                            <div>
                                <span class="product-name">${product.name}</span>
                                <span class="product-price">${currency(product.price)}</span>
                            </div>
                            <div class="product-actions">
                                <button class="icon-btn" data-wish="${product.id}" aria-label="Thêm yêu thích"><i class="fa-regular fa-heart"></i></button>
                                <button class="icon-btn" data-cart="${product.id}" aria-label="Thêm giỏ hàng"><i class="fa-solid fa-cart-plus"></i></button>
                            </div>
                        </div>
                    `;
                    productGrid.appendChild(card);
                });
            };

            const openModal = (modal) => modal.setAttribute('aria-hidden', 'false');
            const closeModal = (modal) => modal.setAttribute('aria-hidden', 'true');

            const openDrawer = (drawer) => drawer.setAttribute('aria-hidden', 'false');
            const closeDrawer = (drawer) => drawer.setAttribute('aria-hidden', 'true');

            const findProduct = (id) => {
                for (const category of categories) {
                    const p = category.products.find((item) => item.id === id);
                    if (p) return p;
                }
                return null;
            };

            const renderWishlist = () => {
                wishlistItemsEl.innerHTML = '';
                if (!wishlist.length) {
                    wishlistItemsEl.innerHTML = '<p class="empty">Chưa có sản phẩm yêu thích.</p>';
                    return;
                }
                wishlist.forEach((item) => {
                    const p = findProduct(item.id);
                    if (!p) return;
                    const row = document.createElement('div');
                    row.className = 'drawer-item';
                    row.innerHTML = `
                        <div class="drawer-thumb" style="background-image:url('${p.image}')"></div>
                        <div class="drawer-info">
                            <span>${p.name}</span>
                            <small>${currency(p.price)}</small>
                        </div>
                        <button class="drawer-remove" data-remove-wish="${p.id}">&times;</button>
                    `;
                    wishlistItemsEl.appendChild(row);
                });
            };

            const renderCart = () => {
                cartItemsEl.innerHTML = '';
                if (!cart.length) {
                    cartItemsEl.innerHTML = '<p class="empty">Chưa có sản phẩm trong giỏ.</p>';
                    cartTotalEl.textContent = currency(0);
                    return;
                }
                let total = 0;
                cart.forEach((item) => {
                    const p = findProduct(item.id);
                    if (!p) return; 
                    const row = document.createElement('div');
                    row.className = 'drawer-item';
                    const lineTotal = p.price * item.qty;
                    total += lineTotal;
                    row.innerHTML = `
                        <div class="drawer-thumb" style="background-image:url('${p.image}')"></div>
                        <div class="drawer-info">
                            <span>${p.name}</span>
                            <small>${currency(p.price)} x ${item.qty}</small>
                            <strong>${currency(lineTotal)}</strong>
                        </div>
                        <div class="drawer-qty">
                            <button data-decrease="${p.id}">-</button>
                            <span>${item.qty}</span>
                            <button data-increase="${p.id}">+</button>
                        </div>
                        <button class="drawer-remove" data-remove-cart="${p.id}">&times;</button>
                    `;
                    cartItemsEl.appendChild(row);
                });
                cartTotalEl.textContent = currency(total);
            };

            const addToWishlist = (id) => {
                if (wishlist.some((w) => w.id === id)) return;
                wishlist.push({ id });
                saveWishlist(); 
                renderWishlist();
            };

            const addToCart = (id) => {
                const existing = cart.find((c) => c.id === id);
                if (existing) {
                    existing.qty += 1;
                } else {
                    cart.push({ id, qty: 1 });
                }
                saveCart(); 
                renderCart();
            };

            const showProductDetail = (id) => {
                const product = findProduct(id);
                if (!product) return;
                currentProduct = product;
                modalMedia.style.backgroundImage = `url('${product.image}')`;
                modalName.textContent = product.name;
                modalPrice.textContent = currency(product.price);
                modalSizes.innerHTML = '';
                product.sizes.forEach((size) => {
                    const btn = document.createElement('button');
                    btn.className = 'size-chip';
                    btn.textContent = size;
                    btn.addEventListener('click', () => {
                        modalSizes.querySelectorAll('.size-chip').forEach((chip) => chip.classList.remove('active'));
                        btn.classList.add('active');
                    });
                    modalSizes.appendChild(btn);
                });
                modalSpecs.innerHTML = '';
                product.specs.forEach((spec) => {
                    const li = document.createElement('li');
                    li.textContent = spec;
                    modalSpecs.appendChild(li);
                });
                openModal(productModal);
            };

            productGrid.addEventListener('click', (e) => {
                const thumb = e.target.closest('.product-thumb');
                const wishBtn = e.target.closest('[data-wish]');
                const cartBtn = e.target.closest('[data-cart]');
                if (thumb?.dataset.id) {
                    showProductDetail(thumb.dataset.id);
                }
                if (wishBtn?.dataset.wish) {
                    addToWishlist(wishBtn.dataset.wish);
                    renderWishlist();
                }
                if (cartBtn?.dataset.cart) {
                    addToCart(cartBtn.dataset.cart);
                    renderCart();
                }
            });

            wishlistItemsEl.addEventListener('click', (e) => {
                const removeId = e.target.dataset.removeWish;
                if (removeId) {
                    wishlist = wishlist.filter((w) => w.id !== removeId);
                    saveWishlist(); 
                    renderWishlist();
                }
            });

            cartItemsEl.addEventListener('click', (e) => {
                const incId = e.target.dataset.increase;
                const decId = e.target.dataset.decrease;
                const removeId = e.target.dataset.removeCart;
                
                let isChanged = false;

                if (incId) {
                    const item = cart.find((c) => c.id === incId);
                    if (item) {
                        item.qty += 1;
                        isChanged = true;
                    }
                }
                if (decId) {
                    const item = cart.find((c) => c.id === decId);
                    if (item && item.qty > 1) {
                        item.qty -= 1;
                        isChanged = true;
                    }
                }
                if (removeId) {
                    cart = cart.filter((c) => c.id !== removeId);
                    isChanged = true;
                }

                if (isChanged) {
                    saveCart(); 
                    renderCart();
                }
            });

            document.querySelector('.icon-wishlist').addEventListener('click', () => {
                renderWishlist();
                openDrawer(wishlistDrawer);
            });
            document.querySelector('.icon-cart').addEventListener('click', () => {
                renderCart();
                openDrawer(cartDrawer);
            });

            document.querySelectorAll('[data-close]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const target = document.getElementById(btn.dataset.close);
                    if (target?.classList.contains('drawer')) closeDrawer(target);
                    if (target?.classList.contains('modal')) closeModal(target);
                });
            });

            productModal.addEventListener('click', (e) => {
                if (e.target === productModal) closeModal(productModal);
            });

            [wishlistDrawer, cartDrawer].forEach((drawer) => {
                drawer.addEventListener('click', (e) => {
                    if (e.target === drawer) closeDrawer(drawer);
                });
            });

            modalAddCart.addEventListener('click', () => {
                if (!currentProduct) return;
                addToCart(currentProduct.id);
                renderCart();
                closeModal(productModal);
                openDrawer(cartDrawer);
            });

            modalAddWish.addEventListener('click', () => {
                if (!currentProduct) return;
                addToWishlist(currentProduct.id);
                renderWishlist();
                closeModal(productModal);
                openDrawer(wishlistDrawer);
            });

            renderProducts('dresses');
            
            renderCart(); 
        })();
    </script>

</body>
</html>