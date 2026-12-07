<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Mail\Orderconfirm;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\OrderComplete;
use App\Support\CourseAccess;
use Carbon\Carbon;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Session;
use Midtrans\Config as MidtransConfig;
use Midtrans\Snap;
use Midtrans\Transaction as MidtransTransaction;

/**
 * Cart, coupons and checkout.
 *
 * Security rules (see docs/ANALISIS.md K3-K5):
 *  - Course name, price and instructor always come from the database, never the request.
 *  - The coupon discount is recomputed from the coupons table on every use.
 *  - A payment is only marked "confirm" after the gateway says so
 *    (Stripe charge result, Midtrans status API or signed webhook).
 */
class CartController extends Controller
{
    /* ------------------------------------------------------------------ */
    /*  Pricing helpers                                                    */
    /* ------------------------------------------------------------------ */

    /** Price the customer pays: the discount price when there is one. */
    public static function priceOf(Course $course): float
    {
        return $course->price; // Course::getPriceAttribute()
    }

    private function addCourseToCart($id)
    {
        $course = Course::visibleOnSite()->find($id);
        if (! $course) {
            return response()->json(['error' => 'Course not found'], 404);
        }

        if (Auth::check() && CourseAccess::hasPurchased(Auth::user(), $course->id)) {
            return response()->json(['error' => 'You already own this course']);
        }

        $inCart = Cart::search(fn ($item) => (int) $item->id === (int) $course->id);
        if ($inCart->isNotEmpty()) {
            return response()->json(['error' => 'Course is already in your cart']);
        }

        Cart::add([
            'id' => $course->id,
            'name' => $course->course_name,
            'qty' => 1,
            'price' => self::priceOf($course),
            'weight' => 1,
            'options' => [
                'image' => $course->course_image,
                'slug' => $course->course_name_slug,
                'instructor' => $course->instructor_id,
            ],
        ]);

        $this->refreshCoupon();

        return response()->json(['success' => 'Successfully Added on Your Cart']);
    }

    /**
     * Rebuild the session cart from the database so stale prices (from before a
     * price change, or a tampered session) never reach the checkout page.
     */
    private function syncCart(): void
    {
        $ids = Cart::content()->pluck('id')->map(fn ($id) => (int) $id)->all();
        Cart::destroy();

        if (! $ids) {
            return;
        }

        $user = Auth::user();
        foreach (Course::visibleOnSite()->whereIn('id', $ids)->get() as $course) {
            if ($user && CourseAccess::hasPurchased($user, $course->id)) {
                continue;
            }
            Cart::add([
                'id' => $course->id,
                'name' => $course->course_name,
                'qty' => 1,
                'price' => self::priceOf($course),
                'weight' => 1,
                'options' => [
                    'image' => $course->course_image,
                    'slug' => $course->course_name_slug,
                    'instructor' => $course->instructor_id,
                ],
            ]);
        }
    }

    /**
     * Items to charge, read from the database.
     *
     * @return Collection<int, array{course_id:int, instructor_id:int, course_title:string, price:float}>
     */
    private function checkoutItems(): Collection
    {
        $ids = Cart::content()->pluck('id')->map(fn ($id) => (int) $id)->unique()->all();

        return Course::visibleOnSite()->whereIn('id', $ids)->get()->map(fn (Course $c) => [
            'course_id' => $c->id,
            'instructor_id' => (int) $c->instructor_id,
            'course_title' => $c->course_name,
            'price' => self::priceOf($c),
        ])->values();
    }

    private function validCoupon(?string $name): ?Coupon
    {
        if (! $name) {
            return null;
        }

        return Coupon::where('coupon_name', $name)
            ->where('status', 1)
            ->where('coupon_validity', '>=', Carbon::now()->format('Y-m-d'))
            ->first();
    }

    /**
     * Subtotal, discount and total for the given items. A course coupon
     * (made by an instructor) only discounts that course.
     *
     * @return array{subtotal: float, discount: float, total: float, coupon: ?Coupon}
     */
    private function totals(Collection $items): array
    {
        $subtotal = round($items->sum('price'), 2);
        $coupon = $this->validCoupon(Session::get('coupon')['coupon_name'] ?? null);
        $discount = 0.0;

        if ($coupon) {
            $percent = min(max((float) $coupon->coupon_discount, 0), 100);
            $base = $coupon->course_id
                ? $items->where('course_id', (int) $coupon->course_id)->sum('price')
                : $subtotal;
            $discount = round($base * $percent / 100, 2);
        }

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => round(max($subtotal - $discount, 0), 2),
            'coupon' => $coupon,
        ];
    }

    /** Keep the session copy (read by the cart/checkout views) in step with the cart. */
    private function refreshCoupon(): void
    {
        if (! Session::has('coupon')) {
            return;
        }

        $totals = $this->totals($this->checkoutItems());
        if (! $totals['coupon']) {
            Session::forget('coupon');

            return;
        }

        $this->storeCoupon($totals['coupon'], $totals);
    }

    private function storeCoupon(Coupon $coupon, array $totals): void
    {
        Session::put('coupon', [
            'coupon_name' => $coupon->coupon_name,
            'coupon_discount' => min(max((float) $coupon->coupon_discount, 0), 100),
            'discount_amount' => $totals['discount'],
            'total_amount' => $totals['total'],
        ]);
    }

    private function cartResponse()
    {
        return response()->json([
            'carts' => Cart::content(),
            'cartTotal' => Cart::total(),
            'cartQty' => Cart::count(),
        ]);
    }

    /* ------------------------------------------------------------------ */
    /*  Cart                                                              */
    /* ------------------------------------------------------------------ */

    public function AddToCart(Request $request, $id)
    {
        return $this->addCourseToCart($id);
    }

    public function BuyToCart(Request $request, $id)
    {
        return $this->addCourseToCart($id);
    }

    public function CartData()
    {
        return $this->cartResponse();
    }

    public function AddMiniCart()
    {
        return $this->cartResponse();
    }

    public function RemoveMiniCart($rowId)
    {
        if (Cart::content()->has($rowId)) {
            Cart::remove($rowId);
        }
        $this->refreshCoupon();

        return response()->json(['success' => 'Course Remove From Cart']);
    }

    public function MyCart()
    {
        $this->syncCart();
        $this->refreshCoupon();

        return view('site.cart.index', $this->summary());
    }

    /**
     * Everything the cart, checkout and payment pages show, computed from the database:
     * cart rows with their course, subtotal, discount, total and the applied coupon.
     */
    private function summary(): array
    {
        $carts = Cart::content();
        $courses = Course::with('user:id,name')->whereIn('id', $carts->pluck('id'))->get()->keyBy('id');
        $totals = $this->totals($this->checkoutItems());

        return [
            'carts' => $carts,
            'courses' => $courses,
            'totals' => $totals,
            'cartTotal' => $totals['subtotal'],
            'cartQty' => Cart::count(),
        ];
    }

    public function GetCartCourse()
    {
        return $this->cartResponse();
    }

    public function CartRemove($rowId)
    {
        return $this->RemoveMiniCart($rowId);
    }

    /* ------------------------------------------------------------------ */
    /*  Coupons                                                           */
    /* ------------------------------------------------------------------ */

    /** Site-wide coupon (made by the admin, not tied to a course). */
    public function CouponApply(Request $request)
    {
        $coupon = $this->validCoupon($request->coupon_name);

        if (! $coupon || $coupon->course_id) {
            return response()->json(['error' => 'Invalid Coupon']);
        }

        Session::put('coupon', ['coupon_name' => $coupon->coupon_name]);
        $this->storeCoupon($coupon, $this->totals($this->checkoutItems()));

        return response()->json(['validity' => true, 'success' => 'Coupon Applied Successfully']);
    }

    /** Course coupon (made by an instructor), applied from the course page. */
    public function InsCouponApply(Request $request)
    {
        $coupon = $this->validCoupon($request->coupon_name);

        if (! $coupon) {
            return response()->json(['error' => 'Invalid Coupon']);
        }

        if (! $coupon->course_id || (int) $coupon->course_id !== (int) $request->course_id) {
            return response()->json(['error' => 'Coupon criteria not met for this course and instructor']);
        }

        Session::put('coupon', ['coupon_name' => $coupon->coupon_name]);
        $this->storeCoupon($coupon, $this->totals($this->checkoutItems()));

        return response()->json(['validity' => true, 'success' => 'Coupon Applied Successfully']);
    }

    public function CouponCalculation()
    {
        $totals = $this->totals($this->checkoutItems());

        if ($totals['coupon'] && Session::has('coupon')) {
            $this->storeCoupon($totals['coupon'], $totals);

            return response()->json([
                'subtotal' => $totals['subtotal'],
                'coupon_name' => $totals['coupon']->coupon_name,
                'coupon_discount' => Session::get('coupon')['coupon_discount'],
                'discount_amount' => $totals['discount'],
                'total_amount' => $totals['total'],
            ]);
        }

        Session::forget('coupon');

        return response()->json(['total' => $totals['subtotal']]);
    }

    public function CouponRemove()
    {
        Session::forget('coupon');

        return response()->json(['success' => 'Coupon Remove Successfully']);
    }

    /* ------------------------------------------------------------------ */
    /*  Checkout                                                          */
    /* ------------------------------------------------------------------ */

    public function CheckoutCreate()
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with([
                'message' => 'You Need to Login First!',
                'alert-type' => 'error',
            ]);
        }

        $this->syncCart();
        $this->refreshCoupon();

        if (Cart::count() === 0) {
            return redirect()->route('index')->with([
                'message' => 'Add at least one Course!',
                'alert-type' => 'error',
            ]);
        }

        return view('site.cart.checkout', $this->summary() + ['user' => Auth::user()]);
    }

    private function customerRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Items the user can still buy, or a redirect explaining why checkout cannot go on.
     */
    private function itemsOrRedirect()
    {
        $this->syncCart();
        $items = $this->checkoutItems();

        if ($items->isEmpty()) {
            return redirect()->route('index')->with([
                'message' => 'Your cart is empty, or you already own these courses.',
                'alert-type' => 'error',
            ]);
        }

        return $items;
    }

    private function newInvoiceNo(): string
    {
        do {
            $invoice = 'EOS'.mt_rand(10000000, 99999999);
        } while (Payment::where('invoice_no', $invoice)->exists());

        return $invoice;
    }

    /**
     * Create the payment and its order rows in one transaction.
     * Order prices are always stored in USD (the course price); the payment total
     * is in the currency actually charged (USD, or IDR for Midtrans).
     *
     * The user's row is locked while checking for an existing checkout of the same
     * courses, so a double click cannot create two payments.
     *
     * @throws \DomainException when the checkout is a duplicate
     */
    private function createPayment(array $customer, string $method, string $type, $total, string $currency, Collection $items, string $status, bool $guardDuplicates = true): Payment
    {
        $superseded = collect();

        $payment = DB::transaction(function () use ($customer, $method, $type, $total, $currency, $items, $status, $guardDuplicates, &$superseded) {
            User::whereKey(Auth::id())->lockForUpdate()->first();

            $pending = Payment::where('status', 'pending')
                ->whereHas('orders', fn ($q) => $q->where('user_id', Auth::id())->whereIn('course_id', $items->pluck('course_id')))
                ->get();

            foreach ($guardDuplicates ? $pending : [] as $old) {
                if ($old->created_at && $old->created_at->gt(now()->subSeconds(30))) {
                    throw new \DomainException('Your order is already being processed.');
                }
                if ($old->payment_type === 'Direct Payment') {
                    throw new \DomainException('You already have a pending order for this course. Please wait for the admin to confirm it.');
                }
                if ($old->payment_type === 'Midtrans') {
                    // The customer starts over: the old, unpaid Midtrans checkout is dropped.
                    $old->update(['status' => 'failed']);
                    $superseded->push($old->invoice_no);
                }
            }

            $now = Carbon::now();

            $payment = Payment::create([
                'name' => $customer['name'],
                'email' => $customer['email'],
                'phone' => $customer['phone'] ?? null,
                'address' => $customer['address'] ?? null,
                'cash_delivery' => $method,
                'total_amount' => $total,
                'currency' => $currency,
                'payment_type' => $type,
                'invoice_no' => $this->newInvoiceNo(),
                'order_date' => $now->format('d F Y'),
                'order_month' => $now->format('F'),
                'order_year' => $now->format('Y'),
                'status' => $status,
            ]);

            foreach ($items as $item) {
                Order::create([
                    'payment_id' => $payment->id,
                    'user_id' => Auth::id(),
                    'course_id' => $item['course_id'],
                    'instructor_id' => $item['instructor_id'],
                    'course_title' => $item['course_title'],
                    'price' => (int) round($item['price']),
                ]);
            }

            return $payment;
        });

        // Best effort: stop the dropped Midtrans checkouts from being paid later.
        if ($superseded->isNotEmpty()) {
            $this->configureMidtrans();
            foreach ($superseded as $invoice) {
                try {
                    MidtransTransaction::cancel($invoice);
                } catch (\Throwable $e) {
                    // Not started at Midtrans yet (404) or already expired: nothing to cancel.
                }
            }
        }

        return $payment;
    }

    private function checkoutError(\DomainException $e)
    {
        return redirect()->route('checkout')->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
    }

    private function clearCart(): void
    {
        Session::forget('coupon');
        Cart::destroy();
    }

    /** Email the buyer and notify the instructors of the purchased courses; never fails the checkout. */
    private function afterOrder(Payment $payment, Collection $items): void
    {
        try {
            Mail::to($payment->email)->send(new Orderconfirm([
                'invoice_no' => $payment->invoice_no,
                'amount' => $payment->formattedTotal(),
                'name' => $payment->name,
                'email' => $payment->email,
            ]));
        } catch (\Throwable $e) {
            Log::warning('Order confirmation mail failed: '.$e->getMessage(), ['payment' => $payment->id]);
        }

        $instructors = User::whereIn('id', $items->pluck('instructor_id')->unique())->get();
        Notification::send($instructors, new OrderComplete($payment->name));
    }

    public function Payment(Request $request)
    {
        $customer = $request->validate($this->customerRules() + [
            'cash_delivery' => ['required', 'in:handcash,stripe,midtrans'],
        ]);

        $items = $this->itemsOrRedirect();
        if (! $items instanceof Collection) {
            return $items;
        }
        $totals = $this->totals($items);

        if ($request->cash_delivery === 'stripe') {
            return view('site.cart.stripe', $this->summary() + ['data' => $customer]);
        }

        if ($request->cash_delivery === 'handcash') {
            // Manual transfer: stays pending until an admin confirms it.
            try {
                $payment = $this->createPayment($customer, 'handcash', 'Direct Payment', $totals['total'], 'USD', $items, 'pending');
            } catch (\DomainException $e) {
                return $this->checkoutError($e);
            }
            $this->clearCart();
            $this->afterOrder($payment, $items);

            return redirect()->route('index')->with([
                'message' => 'Cash Payment Submit Successfully',
                'alert-type' => 'success',
            ]);
        }

        // Midtrans charges in IDR; course prices are stored in USD.
        $rate = (int) config('midtrans.usd_rate');
        $grossAmount = (int) round($totals['total'] * $rate);

        if ($grossAmount < 1) {
            return redirect()->back()->with(['message' => 'Total must be greater than zero.', 'alert-type' => 'error']);
        }

        $this->configureMidtrans();
        // Payment and orders are created now as "pending" and only confirmed after Midtrans says so.
        try {
            $payment = $this->createPayment($customer, 'midtrans', 'Midtrans', $grossAmount, 'IDR', $items, 'pending');
        } catch (\DomainException $e) {
            return $this->checkoutError($e);
        }

        try {
            $snapToken = Snap::getSnapToken([
                'transaction_details' => [
                    'order_id' => $payment->invoice_no,
                    'gross_amount' => $grossAmount,
                ],
                'customer_details' => [
                    'first_name' => $customer['name'],
                    'email' => $customer['email'],
                    'phone' => $customer['phone'] ?? '',
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Midtrans Snap token failed: '.$e->getMessage(), ['payment' => $payment->id]);
            $payment->update(['status' => 'failed']);

            return redirect()->route('checkout')->with([
                'message' => 'Payment gateway is unavailable, please try again.',
                'alert-type' => 'error',
            ]);
        }

        return view('site.cart.midtrans', $this->summary() + [
            'payment' => $payment,
            'order_id' => $payment->invoice_no,
            'snap_token' => $snapToken,
            'client_key' => config('midtrans.client_key'),
            'snap_url' => config('midtrans.is_production')
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js',
        ]);
    }

    public function StripeOrder(Request $request)
    {
        $customer = $request->validate($this->customerRules() + [
            'stripeToken' => ['required', 'string'],
        ]);

        $items = $this->itemsOrRedirect();
        if (! $items instanceof Collection) {
            return $items;
        }
        $totals = $this->totals($items);
        $amountCents = (int) round($totals['total'] * 100);

        if ($amountCents < 50) {
            return redirect()->route('checkout')->with(['message' => 'Total is too small for card payment.', 'alert-type' => 'error']);
        }

        \Stripe\Stripe::setApiKey(config('services.stripe.secret'));

        try {
            $charge = \Stripe\Charge::create([
                'amount' => $amountCents,
                'currency' => 'usd',
                'description' => 'LMS course purchase',
                'source' => $request->input('stripeToken'),
                'receipt_email' => $customer['email'],
            ]);
        } catch (\Throwable $e) {
            Log::warning('Stripe charge failed: '.$e->getMessage());

            return redirect()->route('checkout')->with([
                'message' => 'Card payment failed: '.$e->getMessage(),
                'alert-type' => 'error',
            ]);
        }

        $paid = $charge->paid && $charge->status === 'succeeded';
        // The card is already charged: always record the order (Stripe tokens are single-use,
        // so a double click cannot charge twice).
        $payment = $this->createPayment($customer, 'stripe', 'Stripe', $totals['total'], 'USD', $items, $paid ? 'confirm' : 'pending', false);
        $this->clearCart();
        $this->afterOrder($payment, $items);

        return redirect()->route('index')->with([
            'message' => $paid ? 'Stripe Payment Successful' : 'Stripe payment is being processed',
            'alert-type' => $paid ? 'success' : 'info',
        ]);
    }

    /* ------------------------------------------------------------------ */
    /*  Midtrans                                                          */
    /* ------------------------------------------------------------------ */

    private function configureMidtrans(): void
    {
        MidtransConfig::$serverKey = (string) config('midtrans.server_key');
        MidtransConfig::$isProduction = (bool) config('midtrans.is_production');
        MidtransConfig::$isSanitized = true;
        MidtransConfig::$is3ds = true;
    }

    /** Midtrans payment that belongs to the logged-in user. */
    private function ownMidtransPayment(?string $invoice): ?Payment
    {
        if (! $invoice) {
            return null;
        }

        return Payment::where('invoice_no', $invoice)
            ->where('payment_type', 'Midtrans')
            ->whereHas('orders', fn ($q) => $q->where('user_id', Auth::id()))
            ->first();
    }

    /**
     * Apply a Midtrans transaction status to the payment.
     * A confirmed payment is never downgraded, and the amount must match.
     */
    private function applyMidtransStatus(Payment $payment, ?string $status, ?string $fraud, $grossAmount): Payment
    {
        if ($payment->status === 'confirm') {
            return $payment;
        }

        if ($grossAmount !== null && abs((float) $grossAmount - (float) $payment->total_amount) > 1) {
            Log::warning('Midtrans amount mismatch', ['payment' => $payment->id, 'gross' => $grossAmount]);

            return $payment;
        }

        $new = match (true) {
            $status === 'settlement' => 'confirm',
            $status === 'capture' && $fraud === 'accept' => 'confirm',
            in_array($status, ['deny', 'cancel', 'expire', 'failure'], true) => 'failed',
            default => 'pending',
        };

        if ($new !== $payment->status) {
            $payment->update(['status' => $new]);

            if ($new === 'confirm') {
                $orders = $payment->orders()->get();
                $instructors = User::whereIn('id', $orders->pluck('instructor_id')->unique())->get();
                Notification::send($instructors, new OrderComplete($payment->name));
            }
        }

        return $payment;
    }

    /** Ask Midtrans for the real status of the user's transaction. */
    private function syncMidtrans(Payment $payment): Payment
    {
        if ($payment->status === 'confirm') {
            return $payment;
        }

        $this->configureMidtrans();

        try {
            $status = MidtransTransaction::status($payment->invoice_no);
        } catch (\Throwable $e) {
            // 404 until the customer actually opens a payment method.
            return $payment;
        }

        return $this->applyMidtransStatus(
            $payment,
            $status->transaction_status ?? null,
            $status->fraud_status ?? null,
            $status->gross_amount ?? null
        );
    }

    private function midtransStatusResponse(Payment $payment)
    {
        if ($payment->status === 'confirm') {
            $this->clearCart();
        }

        $messages = [
            'confirm' => 'Payment Confirm Successfully',
            'failed' => 'Payment failed or expired',
            'pending' => 'Waiting for payment',
        ];

        return response()->json([
            'status' => $payment->status,
            'message' => $messages[$payment->status] ?? 'Waiting for payment',
        ]);
    }

    /** Called by the Snap popup callbacks. The browser's data is not trusted: Midtrans is asked directly. */
    public function MidtransOrder(Request $request)
    {
        $invoice = $request->input('order_id') ?? $request->input('result.order_id');
        $payment = $this->ownMidtransPayment($invoice);

        if (! $payment) {
            return response()->json(['message' => 'Payment not found.'], 404);
        }

        return $this->midtransStatusResponse($this->syncMidtrans($payment));
    }

    /** Polled by the payment page. */
    public function PaymentStatus($invoice)
    {
        $payment = $this->ownMidtransPayment($invoice);
        abort_unless($payment, 404);

        return $this->midtransStatusResponse($this->syncMidtrans($payment));
    }

    /**
     * Midtrans HTTP notification (webhook). Set this URL as the "Payment Notification URL"
     * in the Midtrans dashboard: {APP_URL}/midtrans/notification
     */
    public function MidtransNotification(Request $request)
    {
        $orderId = (string) $request->input('order_id');
        $statusCode = (string) $request->input('status_code');
        $grossAmount = (string) $request->input('gross_amount');
        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.config('midtrans.server_key'));

        if (! $request->filled('signature_key') || ! hash_equals($expected, (string) $request->input('signature_key'))) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $payment = Payment::where('invoice_no', $orderId)->where('payment_type', 'Midtrans')->first();
        if (! $payment) {
            return response()->json(['message' => 'Payment not found'], 404);
        }

        $this->applyMidtransStatus(
            $payment,
            $request->input('transaction_status'),
            $request->input('fraud_status'),
            $grossAmount
        );

        return response()->json(['message' => 'OK']);
    }

    /* ------------------------------------------------------------------ */

    public function markAsRead(Request $request, $notificationId)
    {
        $user = Auth::user();
        $notification = $user->notifications()->where('id', $notificationId)->first();

        if ($notification) {
            $notification->markAsRead();
        }

        return response()->json(['count' => $user->unreadNotifications()->count()]);
    }
}
