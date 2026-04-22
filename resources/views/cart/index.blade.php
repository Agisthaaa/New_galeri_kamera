@extends('layouts.app')

@section('title', 'Keranjang Belanja - Sewa Kamera')

@section('styles')
<style>
    .cart-card {
        background: var(--white);
        border-radius: 15px;
        padding: 2rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        margin-bottom: 1.5rem;
    }

    .cart-item {
        display: flex;
        align-items: center;
        padding: 1.5rem;
        border-bottom: 1px solid var(--light-gray);
    }

    .cart-item:last-child {
        border-bottom: none;
    }

    .cart-item-image {
        width: 120px;
        height: 120px;
        object-fit: cover;
        border-radius: 10px;
        background: var(--light-gray);
        margin-right: 1.5rem;
    }

    .cart-item-details {
        flex: 1;
    }

    .cart-item-name {
        font-size: 1.2rem;
        font-weight: 600;
        color: var(--dark-gray);
        margin-bottom: 0.5rem;
    }

    .cart-item-info {
        color: var(--medium-gray);
        font-size: 0.9rem;
        margin-bottom: 0.3rem;
    }

    .cart-item-price {
        color: var(--primary-red);
        font-size: 1.3rem;
        font-weight: 700;
        margin-top: 0.5rem;
    }

    .cart-item-price-original {
        color: var(--medium-gray);
        font-size: 1rem;
        font-weight: 400;
        text-decoration: line-through;
        margin-top: 0.3rem;
    }

    .cart-item-actions {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        align-items: flex-end;
    }

    .quantity-control {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .quantity-control button {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        border: 2px solid var(--primary-red);
        background: var(--white);
        color: var(--primary-red);
        font-weight: 700;
        cursor: pointer;
        transition: all 0.3s;
    }

    .quantity-control button:hover {
        background: var(--primary-red);
        color: var(--white);
    }

    .quantity-control input {
        width: 60px;
        text-align: center;
        border: 2px solid var(--light-gray);
        border-radius: 8px;
        padding: 0.5rem;
        font-weight: 600;
    }

    .cart-summary {
        background: var(--light-gray);
        border-radius: 15px;
        padding: 2rem;
        position: sticky;
        top: 100px;
    }

    .cart-summary h5 {
        font-weight: 700;
        color: var(--dark-gray);
        margin-bottom: 1.5rem;
    }

    .summary-item {
        display: flex;
        justify-content: space-between;
        padding: 0.8rem 0;
        border-bottom: 1px solid rgba(0,0,0,0.1);
    }

    .summary-item:last-child {
        border-bottom: none;
        padding-top: 1rem;
        margin-top: 1rem;
        border-top: 2px solid var(--dark-gray);
        font-size: 1.3rem;
        font-weight: 700;
        color: var(--primary-red);
    }

    .discount-row {
        display: flex;
        justify-content: space-between;
        padding: 0.8rem 0;
        border-bottom: 1px solid rgba(0,0,0,0.1);
        color: #16a34a;
        font-weight: 600;
    }

    .discount-badge {
        display: inline-block;
        background: #dcfce7;
        color: #16a34a;
        border-radius: 8px;
        padding: 0.2rem 0.7rem;
        font-size: 0.85rem;
        font-weight: 700;
        margin-left: 0.5rem;
    }

    .empty-cart {
        text-align: center;
        padding: 4rem 2rem;
    }

    .empty-cart i {
        font-size: 6rem;
        color: var(--medium-gray);
        opacity: 0.3;
        margin-bottom: 1.5rem;
    }

    /* Member Code Styles */
    .member-code-card {
        background: linear-gradient(135deg, #EDE9FE 0%, #DDD6FE 100%);
        border-radius: 15px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }

    .member-code-card h5 {
        color: #5B21B6;
        font-weight: 700;
        margin-bottom: 1rem;
    }

    .member-info-box {
        background: white;
        border-radius: 10px;
        padding: 1.5rem;
        margin-top: 1rem;
    }

    .member-info-box .member-header {
        display: flex;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid var(--light-gray);
    }

    .member-info-box .member-header i {
        font-size: 2.5rem;
        margin-right: 1rem;
    }

    @media (max-width: 768px) {
        .cart-item {
            flex-direction: column;
            text-align: center;
        }
        .cart-item-image {
            margin-right: 0;
            margin-bottom: 1rem;
        }
        .cart-item-actions {
            align-items: center;
        }
    }
</style>
@endsection

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-3"><i class="fas fa-shopping-cart"></i> Keranjang <span style="color: var(--primary-red);">Belanja</span></h2>
        <p class="text-muted">Kelola pesanan Anda sebelum checkout</p>
    </div>
</div>

@if($cartItems->isEmpty())
    <div class="cart-card">
        <div class="empty-cart">
            <i class="fas fa-shopping-cart"></i>
            <h4>Keranjang Anda Kosong</h4>
            <p class="text-muted mb-4">Belum ada produk di keranjang. Mulai belanja sekarang!</p>
            <a href="{{ route('products.index') }}" class="btn btn-primary-custom btn-lg">
                <i class="fas fa-camera"></i> Lihat Produk
            </a>
        </div>
    </div>
@else
<div class="row">
    <!-- Cart Items -->
    <div class="col-lg-8">
        <div class="cart-card">
            @foreach($cartItems as $item)
            <div class="cart-item">
                <div>
                    @if($item->product->image)
                        <img src="{{ asset('uploads/products/' . $item->product->image) }}" class="cart-item-image" alt="{{ $item->product->name }}">
                    @else
                        <div class="cart-item-image d-flex align-items-center justify-content-center">
                            <i class="fas fa-camera" style="font-size: 3rem; color: var(--medium-gray);"></i>
                        </div>
                    @endif
                </div>

                <div class="cart-item-details">
                    <h5 class="cart-item-name">{{ $item->product->name }}</h5>
                    <p class="cart-item-info">
                        <i class="fas fa-tag"></i> {{ $item->product->category->name }}
                    </p>
                    <p class="cart-item-info">
                        <i class="fas fa-clock"></i>
                        @switch($item->duration)
                            @case('6_hours') 6 Jam @break
                            @case('12_hours') 12 Jam @break
                            @case('24_hours') 24 Jam @break
                            @case('1_5_days') 1.5 Hari @break
                        @endswitch
                    </p>
                    <p class="cart-item-info">
                        <i class="fas fa-calendar"></i> {{ \Carbon\Carbon::parse($item->rental_date)->format('d M Y') }}
                        <i class="fas fa-arrow-right mx-2"></i>
                        {{ \Carbon\Carbon::parse($item->rental_end)->format('d M Y H:i') }}
                    </p>

                    {{-- Harga original (muncul jika ada diskon) --}}
                    <p class="cart-item-price-original item-price-original"
                       data-original="{{ $item->subtotal }}"
                       @if($memberDiscount == 0) style="display: none;" @endif>
                        Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                    </p>

                    {{-- Harga setelah diskon (atau harga normal) --}}
                    <p class="cart-item-price item-price-display"
                       data-original="{{ $item->subtotal }}">
                        @if($memberDiscount > 0)
                            Rp {{ number_format($item->subtotal * (1 - $memberDiscount / 100), 0, ',', '.') }}
                        @else
                            Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                        @endif
                    </p>
                </div>

                <div class="cart-item-actions">
                    <div class="quantity-control">
                        <button type="button" onclick="updateQuantity({{ $item->id }}, {{ $item->quantity - 1 }})">-</button>
                        <input type="number" value="{{ $item->quantity }}" readonly>
                        <button type="button" onclick="updateQuantity({{ $item->id }}, {{ $item->quantity + 1 }})">+</button>
                    </div>

                    <form action="{{ route('cart.remove', $item->id) }}" method="POST" onsubmit="return confirm('Hapus item ini dari keranjang?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm">
                            <i class="fas fa-trash"></i> Hapus
                        </button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Member Code Verification -->
        <div class="member-code-card">
            <h5><i class="fas fa-id-card"></i> Punya Kartu Member?</h5>
            <p class="text-muted mb-3" style="font-size: 0.9rem;">
                Masukkan kode member Anda untuk mendapatkan benefit eksklusif!
            </p>

            <div class="input-group mb-3">
                <input type="text"
                       class="form-control form-control-lg"
                       id="memberCodeInput"
                       placeholder="Contoh: MBR-BRO-0001"
                       value="{{ $memberCode }}"
                       style="text-transform: uppercase;">
                <button class="btn btn-primary" type="button" id="verifyMemberBtn">
                    <i class="fas fa-check-circle"></i> Verifikasi
                </button>
                {{-- ✅ Tombol hapus diskon jika sudah aktif --}}
                @if($memberDiscount > 0)
                <button class="btn btn-outline-danger" type="button" id="removeMemberBtn">
                    <i class="fas fa-times"></i> Hapus
                </button>
                @endif
            </div>

            <!-- Member Info (Hidden by default, tampil jika ada diskon dari session) -->
            <div id="memberInfo" @if($memberDiscount == 0) style="display: none;" @endif>
                <div class="member-info-box" id="memberInfoBox">
                    <div class="member-header">
                        <i id="memberIcon"></i>
                        <div>
                            <h6 class="mb-0" id="memberName" style="font-weight: 700;"></h6>
                            <small id="memberEmail" class="text-muted"></small>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <p class="mb-2"><strong>Level:</strong> <span id="memberLevelName"></span></p>
                            <p class="mb-2"><strong>Total Transaksi:</strong> <span id="memberOrders"></span>x</p>
                        </div>
                        <div class="col-6">
                            <p class="mb-2"><strong>Diskon:</strong> <span id="memberDiscount" style="color: var(--primary-red); font-weight: 700;"></span></p>
                        </div>
                    </div>
                    <hr>
                    <p class="mb-2"><strong>Benefits:</strong></p>
                    <ul id="memberBenefits" style="font-size: 0.9rem;"></ul>
                </div>
            </div>

            <!-- Error Message -->
            <div id="memberError" class="alert alert-danger" style="display: none; margin-top: 1rem;">
                <i class="fas fa-exclamation-circle"></i> <span id="errorMessage"></span>
            </div>
        </div>
    </div>

    <!-- Cart Summary -->
    <div class="col-lg-4">
        <div class="cart-summary">
            <h5><i class="fas fa-receipt"></i> Ringkasan Pesanan</h5>

            <div class="summary-item">
                <span>Total Item</span>
                <span>{{ $cartItems->count() }} Produk</span>
            </div>

            <div class="summary-item">
                <span>Subtotal</span>
                <span id="summarySubtotal">Rp {{ number_format($total, 0, ',', '.') }}</span>
            </div>

            {{-- ✅ Diskon dari server (session Laravel) --}}
            <div class="discount-row" id="discountRow"
                 @if($memberDiscount == 0) style="display: none;" @endif>
                <span>
                    Diskon Member
                    <span class="discount-badge" id="discountBadge">{{ $memberDiscount > 0 ? $memberDiscount . '%' : '' }}</span>
                </span>
                <span id="discountAmount">
                    @if($memberDiscount > 0)
                        - Rp {{ number_format($discountAmount, 0, ',', '.') }}
                    @else
                        - Rp 0
                    @endif
                </span>
            </div>

            <div class="summary-item">
                <span>Total</span>
                <span id="summaryTotal">Rp {{ number_format($totalAfterDiscount, 0, ',', '.') }}</span>
            </div>

            <a href="{{ route('checkout.index') }}" class="btn btn-primary-custom w-100 btn-lg mt-3" id="checkoutBtn"
               data-base-total="{{ $total }}">
                <i class="fas fa-credit-card"></i> Lanjut ke Checkout
            </a>

            <a href="{{ route('products.index') }}" class="btn btn-outline-secondary w-100 mt-2">
                <i class="fas fa-arrow-left"></i> Lanjut Belanja
            </a>
        </div>
    </div>
</div>
@endif
@endsection

@section('scripts')
<script>
// ============================================================
// FORMAT ANGKA ke Rupiah
// ============================================================
function formatRupiah(number) {
    return 'Rp ' + Math.round(number).toLocaleString('id-ID');
}

// ============================================================
// UPDATE QUANTITY
// ============================================================
function updateQuantity(cartId, newQuantity) {
    if (newQuantity < 1) {
        alert('Jumlah minimal adalah 1');
        return;
    }

    fetch(`/cart/update/${cartId}`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ quantity: newQuantity })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Terjadi kesalahan. Silakan coba lagi.');
    });
}

// ============================================================
// APPLY DISKON KE SEMUA ITEM & SUMMARY
// ============================================================
function applyDiscount(discountPercentage) {
    const discountDecimal = discountPercentage / 100;

    let totalOriginal = 0;
    document.querySelectorAll('.item-price-display').forEach(function(el) {
        const original = parseFloat(el.getAttribute('data-original'));
        totalOriginal += original;
    });

    if (discountPercentage > 0) {
        document.querySelectorAll('.item-price-display').forEach(function(el) {
            const original   = parseFloat(el.getAttribute('data-original'));
            const discounted = original * (1 - discountDecimal);

            const originalEl = el.previousElementSibling;
            if (originalEl && originalEl.classList.contains('item-price-original')) {
                originalEl.style.display = 'block';
            }

            el.textContent = formatRupiah(discounted);
        });

        const discountAmount    = totalOriginal * discountDecimal;
        const totalAfterDiscount = totalOriginal - discountAmount;

        document.getElementById('discountRow').style.display    = 'flex';
        document.getElementById('discountBadge').textContent    = discountPercentage + '%';
        document.getElementById('discountAmount').textContent   = '- ' + formatRupiah(discountAmount);
        document.getElementById('summaryTotal').textContent     = formatRupiah(totalAfterDiscount);
    } else {
        resetDiscountUI();
    }
}

// ============================================================
// RESET DISKON (tampilan saja, hapus juga ke server)
// ============================================================
function resetDiscountUI() {
    document.querySelectorAll('.item-price-display').forEach(function(el) {
        const original = parseFloat(el.getAttribute('data-original'));
        el.textContent = formatRupiah(original);

        const originalEl = el.previousElementSibling;
        if (originalEl && originalEl.classList.contains('item-price-original')) {
            originalEl.style.display = 'none';
        }
    });

    const total = parseFloat(document.getElementById('checkoutBtn').getAttribute('data-base-total'));
    document.getElementById('discountRow').style.display  = 'none';
    document.getElementById('summaryTotal').textContent   = formatRupiah(total);
}

// ============================================================
// VERIFY MEMBER CODE — simpan ke Laravel Session
// ============================================================
document.getElementById('verifyMemberBtn').addEventListener('click', function() {
    const memberCode = document.getElementById('memberCodeInput').value.trim().toUpperCase();
    const btn        = this;

    if (!memberCode) {
        showError('Masukkan kode member terlebih dahulu!');
        return;
    }

    btn.disabled    = true;
    btn.innerHTML   = '<i class="fas fa-spinner fa-spin"></i> Verifikasi...';

    document.getElementById('memberInfo').style.display  = 'none';
    document.getElementById('memberError').style.display = 'none';

    fetch('/cart/verify-member', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ member_code: memberCode })
    })
    .then(response => response.json())
    .then(data => {
        btn.disabled  = false;
        btn.innerHTML = '<i class="fas fa-check-circle"></i> Verifikasi';

        if (data.success) {
            showMemberInfo(data.data);
            // ✅ Diskon sudah disimpan ke Laravel Session oleh server
            // Kita hanya update tampilan di sini
            applyDiscount(data.data.discount_percentage);
        } else {
            showError(data.message);
            resetDiscountUI();
        }
    })
    .catch(error => {
        btn.disabled  = false;
        btn.innerHTML = '<i class="fas fa-check-circle"></i> Verifikasi';
        showError('Terjadi kesalahan. Silakan coba lagi.');
        console.error('Error:', error);
    });
});

// ============================================================
// HAPUS DISKON MEMBER
// ============================================================
const removeMemberBtn = document.getElementById('removeMemberBtn');
if (removeMemberBtn) {
    removeMemberBtn.addEventListener('click', function() {
        fetch('/cart/remove-member-discount', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        })
        .then(() => {
            // Reload agar session bersih
            location.reload();
        });
    });
}

function showMemberInfo(member) {
    const memberInfoBox = document.getElementById('memberInfoBox');

    let bgColor, borderColor;
    if (member.level === 'bronze') {
        bgColor     = '#FEF3C7';
        borderColor = '#CD7F32';
    } else if (member.level === 'silver') {
        bgColor     = '#E5E7EB';
        borderColor = '#C0C0C0';
    } else {
        bgColor     = '#EDE9FE';
        borderColor = '#E5E4E2';
    }

    memberInfoBox.style.backgroundColor = bgColor;
    memberInfoBox.style.borderLeft      = `4px solid ${borderColor}`;

    document.getElementById('memberIcon').className        = member.level_icon;
    document.getElementById('memberIcon').style.color     = member.level_color;
    document.getElementById('memberName').textContent      = member.name;
    document.getElementById('memberEmail').textContent     = member.email;
    document.getElementById('memberLevelName').textContent = member.level_name;
    document.getElementById('memberOrders').textContent    = member.total_orders;
    document.getElementById('memberDiscount').textContent  = member.discount_percentage + '%';

    const benefitsList = document.getElementById('memberBenefits');
    benefitsList.innerHTML = '';
    member.benefits.forEach(benefit => {
        const li       = document.createElement('li');
        li.textContent = benefit;
        benefitsList.appendChild(li);
    });

    document.getElementById('memberInfo').style.display = 'block';
}

function showError(message) {
    document.getElementById('errorMessage').textContent    = message;
    document.getElementById('memberError').style.display  = 'block';
}

document.getElementById('memberCodeInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        document.getElementById('verifyMemberBtn').click();
    }
});
</script>
@endsection
