<?php
require_once __DIR__ . '/inc/header.php';

// মোট সাবস্ক্রাইবার সংখ্যা বের করা (আপনার Database ক্লাস বা mysqli কানেকশন অনুযায়ী)
$totalSubscribers = 0;
if (isset($db->link) && $db->link instanceof mysqli) {
    $db->link->set_charset("utf8mb4");
    $cntRes = $db->link->query("SELECT COUNT(*) AS total FROM `push_subscriptions`");
    if ($cntRes && $row = $cntRes->fetch_assoc()) {
        $totalSubscribers = (int)$row['total'];
    }
}
?>

<div class="max-w-3xl mx-auto">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-paper-plane text-emerald-600"></i>
                <span>Web Push Notification পাঠান</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                সাবস্ক্রাইব করা ইউজারদের ব্রাউজারে সরাসরি পুশ নোটিফিকেশন পাঠান
            </p>
        </div>

        <div class="inline-flex items-center gap-2 bg-emerald-50 border border-emerald-200 text-emerald-700 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold self-start sm:self-auto">
            <i class="fa-solid fa-users"></i>
            <span>মোট সাবস্ক্রাইবার:</span>
            <span id="subscriberCountBadge" class="font-extrabold text-emerald-800"><?php echo $totalSubscribers; ?></span>
        </div>
    </div>

    <!-- Push Sender Form Card -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-5 sm:p-6">
        <form id="adminPushSenderForm" class="space-y-4">
            <div>
                <label for="push_title" class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1.5">
                    নোটিফিকেশনের শিরোনাম (Title) <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="push_title"
                    name="title"
                    required
                    maxlength="120"
                    placeholder="যেমন: নতুন BCS মডেল টেস্ট লাইভ হয়েছে!"
                    class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none transition"
                />
            </div>

            <div>
                <label for="push_body" class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1.5">
                    মেসেজ বডি (Body) <span class="text-rose-500">*</span>
                </label>
                <textarea
                    id="push_body"
                    name="body"
                    rows="3"
                    required
                    maxlength="300"
                    placeholder="যেমন: আজ রাত ৯টায় ফুল মডেল টেস্ট শুরু হবে। এখনই প্রস্তুতি নিন।"
                    class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none transition"
                ></textarea>
            </div>

            <div>
                <label for="push_url" class="block text-xs sm:text-sm font-semibold text-slate-700 mb-1.5">
                    ক্লিক করলে যে লিংকে যাবে (Target URL)
                </label>
                <input
                    type="text"
                    id="push_url"
                    name="url"
                    value="/mcq/"
                    placeholder="/mcq/index.php অথবা https://mcq.vfctechbd.com/"
                    class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-300 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 outline-none transition"
                />
                <p class="text-[11px] text-slate-400 mt-1">
                    লোকাল টেস্টে <code class="text-slate-600">/mcq/</code> এবং লাইভ ডোমেইনে প্রয়োজন অনুযায়ী লিংক দিন।
                </p>
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <button
                    type="reset"
                    class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-50 text-xs sm:text-sm font-semibold transition cursor-pointer"
                >
                    রিসেট
                </button>
                <button
                    type="submit"
                    id="pushSubmitBtn"
                    class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-xs sm:text-sm font-bold shadow-sm transition inline-flex items-center gap-2 cursor-pointer"
                >
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>নোটিফিকেশন পাঠান</span>
                </button>
            </div>
        </form>

        <!-- Result Alert Box -->
        <div id="pushResultAlert" class="hidden mt-5 p-4 rounded-xl text-xs sm:text-sm border"></div>
    </div>
</div>

<script>
(function () {
    const form = document.getElementById('adminPushSenderForm');
    const btn = document.getElementById('pushSubmitBtn');
    const alertBox = document.getElementById('pushResultAlert');
    const countBadge = document.getElementById('subscriberCountBadge');

    if (!form) return;

    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const title = document.getElementById('push_title').value.trim();
        const body = document.getElementById('push_body').value.trim();
        const url = document.getElementById('push_url').value.trim() || '/mcq/';

        if (!title || !body) return;

        btn.disabled = true;
        const originalBtnHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>পাঠানো হচ্ছে...</span>';
        alertBox.classList.add('hidden');

        try {
            // admin ফোল্ডারের বাইরে থাকা ../send_push.php কল করা হচ্ছে
            const response = await fetch('../send_push.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ title: title, body: body, url: url })
            });

            const rawText = await response.text();
            let data;
            try {
                data = JSON.parse(rawText);
            } catch (parseErr) {
                throw new Error('সার্ভার থেকে সঠিক JSON পাওয়া যায়নি: ' + rawText);
            }

            alertBox.classList.remove('hidden');
            alertBox.className = 'mt-5 p-4 rounded-xl text-xs sm:text-sm border';

            if (response.ok && data.ok) {
                alertBox.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800');
                const total = Number(data.total ?? 0);
                const sent = Number(data.sent ?? 0);
                const failed = Number(data.failed ?? 0);

                alertBox.innerHTML = `
                    <div class="font-bold flex items-center gap-2 mb-1">
                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                        <span>পুশ নোটিফিকেশন সফলভাবে প্রসেস হয়েছে!</span>
                    </div>
                    <div>মোট সাবস্ক্রাইবার: <strong>${total}</strong> | সফলভাবে পাঠানো: <strong>${sent}</strong> | ব্যর্থ: <strong>${failed}</strong></div>
                `;

                if (countBadge && typeof data.total !== 'undefined') {
                    countBadge.textContent = String(total);
                }
            } else {
                alertBox.classList.add('bg-rose-50', 'border-rose-200', 'text-rose-800');
                alertBox.innerHTML = `
                    <div class="font-bold flex items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
                        <span>${data.message || 'নোটিফিকেশন পাঠানো যায়নি।'}</span>
                    </div>
                `;
            }
        } catch (err) {
            alertBox.classList.remove('hidden');
            alertBox.className = 'mt-5 p-4 rounded-xl text-xs sm:text-sm border bg-rose-50 border-rose-200 text-rose-800';
            alertBox.innerHTML = `
                <div class="font-bold flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                    <span>সমস্যা হয়েছে: ${err.message}</span>
                </div>
            `;
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalBtnHtml;
        }
    });
})();
</script>

<?php
if (file_exists(__DIR__ . '/inc/footer.php')) {
    require_once __DIR__ . '/inc/footer.php';
} else {
    echo '</main></body></html>';
}
?>
