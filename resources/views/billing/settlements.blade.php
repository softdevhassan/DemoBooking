@extends('layouts.dashboard')

@section('title', 'Party Settlements')

@section('content')
    <div x-data="settlementsPage" class="space-y-5">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">Party Settlements</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Record corporate cheque settlements (CV) with automatic SRB &amp; Income Tax WHT deductions.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    onclick="window.openCurrentPrintModal('Party Settlements Register')"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-700 dark:text-slate-200 hover:border-accent-500"
                >
                    <i class="ri-printer-line text-sm"></i>
                    <span>Print</span>
                </button>
                <button
                    type="button"
                    @click="openCreate()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-accent-500"
                >
                    <i class="ri-add-line text-sm"></i>
                    <span>New Settlement</span>
                </button>
            </div>
        </div>

        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('settlements.index') }}" class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3 items-end">
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Search</label>
                    <div class="relative">
                        <i class="ri-search-line absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                        <input
                            type="text"
                            name="search"
                            value="{{ $filters['search'] ?? '' }}"
                            placeholder="CV #, Cheque #, Party, Narration..."
                            class="w-full pl-8 pr-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500"
                        />
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Party</label>
                    <select name="party_id" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                        <option value="">All Parties</option>
                        @foreach($parties as $party)
                            <option value="{{ $party->id }}" @selected(($filters['party_id'] ?? null) == $party->id)>{{ $party->account_title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">Bank</label>
                    <select name="bank_account_id" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500">
                        <option value="">All Banks</option>
                        @foreach($bankAccounts as $bank)
                            <option value="{{ $bank->id }}" @selected(($filters['bank_account_id'] ?? null) == $bank->id)>{{ $bank->account_title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">From Date</label>
                    <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 dark:text-slate-400 mb-1">To Date</label>
                    <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-accent-500" />
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 text-white text-xs font-medium">
                        <i class="ri-filter-3-line"></i>
                        <span>Filter</span>
                    </button>
                    <a href="{{ route('settlements.index') }}" class="px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:border-accent-500">
                        Clear
                    </a>
                </div>
            </div>
        </form>

        {{-- Table --}}
        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 border-b border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-300">
                        <tr>
                            <th class="px-3.5 py-2.5 font-semibold">CV #</th>
                            <th class="px-3.5 py-2.5 font-semibold">Date</th>
                            <th class="px-3.5 py-2.5 font-semibold">Party</th>
                            <th class="px-3.5 py-2.5 font-semibold">Bank &amp; Cheque #</th>
                            <th class="px-3.5 py-2.5 font-semibold text-right">Gross Settled</th>
                            <th class="px-3.5 py-2.5 font-semibold text-right">SRB Withheld</th>
                            <th class="px-3.5 py-2.5 font-semibold text-right">Income Tax WHT</th>
                            <th class="px-3.5 py-2.5 font-semibold text-right">Net Cheque</th>
                            <th class="px-3.5 py-2.5 font-semibold text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($settlements as $s)
                            @php $bd = $breakdowns[$s->id] ?? []; @endphp
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                <td class="px-3.5 py-2.5 font-semibold text-slate-900 dark:text-slate-100">
                                    <a href="{{ route('settlements.show', $s->voucher_no) }}" class="hover:text-accent-500">{{ $s->voucher_no }}</a>
                                </td>
                                <td class="px-3.5 py-2.5 tabular-nums text-slate-600 dark:text-slate-300">{{ $s->voucher_date?->format('d M Y') }}</td>
                                <td class="px-3.5 py-2.5 font-medium text-slate-900 dark:text-slate-100">{{ $bd['party']?->account_title ?? '-' }}</td>
                                <td class="px-3.5 py-2.5 text-slate-600 dark:text-slate-300">
                                    <div>{{ $bd['bank']?->account_title ?? '-' }}</div>
                                    @if($s->cheque_no)
                                        <div class="text-[11px] text-slate-500">Chq: {{ $s->cheque_no }}</div>
                                    @endif
                                </td>
                                <td class="px-3.5 py-2.5 text-right tabular-nums">{{ number_format((float) ($bd['gross_amount'] ?? 0), 2) }}</td>
                                <td class="px-3.5 py-2.5 text-right tabular-nums text-amber-600 dark:text-amber-400">{{ number_format((float) ($bd['srb_amount'] ?? 0), 2) }}</td>
                                <td class="px-3.5 py-2.5 text-right tabular-nums text-amber-600 dark:text-amber-400">{{ number_format((float) ($bd['wht_amount'] ?? 0), 2) }}</td>
                                <td class="px-3.5 py-2.5 text-right tabular-nums font-bold text-emerald-600 dark:text-emerald-400">{{ number_format((float) ($bd['net_cheque'] ?? 0), 2) }}</td>
                                <td class="px-3.5 py-2.5 text-right">
                                    <div class="inline-flex items-center gap-1">
                                        <a
                                            href="{{ route('settlements.show', $s->voucher_no) }}"
                                            title="View Settlement"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                        >
                                            <i class="ri-eye-line"></i>
                                        </a>
                                        <button
                                            type="button"
                                            onclick="window.openPrintModal('{{ route('settlements.print', $s->voucher_no) }}', 'Settlement {{ $s->voucher_no }}')"
                                            title="Print Receipt"
                                            class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-accent-500 hover:text-accent-500"
                                        >
                                            <i class="ri-printer-line"></i>
                                        </button>
                                        <form method="POST" action="{{ route('settlements.destroy', $s->voucher_no) }}" onsubmit="return confirm('Delete Settlement {{ $s->voucher_no }} and reverse its ledger entries?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                title="Delete Settlement"
                                                class="p-1.5 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-rose-500 hover:text-rose-500"
                                            >
                                                <i class="ri-delete-bin-line"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-10 text-center text-slate-500 dark:text-slate-400">
                                    No settlements found. Click "New Settlement" to record a party cheque receipt.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($settlements->hasPages())
                <div class="px-4 py-3 border-t border-slate-200 dark:border-slate-800">
                    {{ $settlements->links() }}
                </div>
            @endif
        </div>

        {{-- New Settlement Modal --}}
        <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-950/60 flex items-center justify-center p-4">
            <div @click.outside="modalOpen = false" class="w-full max-w-3xl max-h-[92vh] overflow-y-auto rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900">
                <div class="px-5 py-3.5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between sticky top-0 bg-white dark:bg-slate-900 z-10">
                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">Record Party Settlement (CV)</h3>
                    <button type="button" @click="modalOpen = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-700 dark:hover:text-slate-200">
                        <i class="ri-close-line text-lg"></i>
                    </button>
                </div>

                <form method="POST" action="{{ route('settlements.store') }}" class="p-5 space-y-4">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Party Account</label>
                            <select name="party_account_id" x-model="form.party_account_id" @change="onPartyChange()" required data-no-search="1" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                <option value="">Select Party...</option>
                                @foreach($parties as $party)
                                    <option value="{{ $party->id }}">{{ $party->account_code }} - {{ $party->account_title }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Receiving Bank / Cash Account</label>
                            <select name="bank_account_id" x-model="form.bank_account_id" required data-no-search="1" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                <option value="">Select Bank / Cash...</option>
                                @foreach($bankAccounts as $bank)
                                    <option value="{{ $bank->id }}">{{ $bank->account_code }} - {{ $bank->account_title }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Party Outstanding Summary Strip --}}
                    <template x-if="partySummary">
                        <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 p-3 flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div>
                                <span class="text-slate-500">Total Billed:</span>
                                <span class="font-semibold ml-1 tabular-nums" x-text="formatMoney(partySummary.total_billed)"></span>
                            </div>
                            <div>
                                <span class="text-slate-500">Ledger Debit:</span>
                                <span class="font-semibold ml-1 tabular-nums" x-text="formatMoney(partySummary.total_debit)"></span>
                            </div>
                            <div>
                                <span class="text-slate-500">Ledger Credit:</span>
                                <span class="font-semibold ml-1 tabular-nums" x-text="formatMoney(partySummary.total_credit)"></span>
                            </div>
                            <div>
                                <span class="text-slate-600 dark:text-slate-300 font-medium">Outstanding Balance:</span>
                                <span class="font-bold text-accent-600 dark:text-accent-400 ml-1 tabular-nums" x-text="formatMoney(partySummary.outstanding_balance)"></span>
                            </div>
                        </div>
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Settlement Date</label>
                            <input type="date" name="voucher_date" x-model="form.voucher_date" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Cheque / Instrument #</label>
                            <input type="text" name="cheque_no" x-model="form.cheque_no" placeholder="e.g. CHQ-44821" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Gross Bill / Settlement Amount</label>
                            <input type="number" step="0.01" min="0.01" name="gross_amount" x-model.number="form.gross_amount" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 tabular-nums font-semibold">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">SRB Mode</label>
                            <select name="srb_mode" x-model="form.srb_mode" data-no-search="1" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">
                                <option value="inclusive">Inclusive</option>
                                <option value="exclusive">Exclusive</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">SRB Rate (%)</label>
                            <input type="number" step="0.01" min="0" max="100" name="srb_rate" x-model.number="form.srb_rate" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 tabular-nums">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">SRB Withheld (%)</label>
                            <input type="number" step="0.01" min="0" max="100" name="srb_withheld_pct" x-model.number="form.srb_withheld_pct" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 tabular-nums">
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Income Tax WHT (%)</label>
                            <input type="number" step="0.01" min="0" max="100" name="wht_rate" x-model.number="form.wht_rate" required class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 tabular-nums">
                        </div>
                    </div>

                    {{-- Live Breakdown --}}
                    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50 p-3.5 grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div>
                            <div class="text-[11px] text-slate-500">Gross Settled</div>
                            <div class="font-semibold tabular-nums" x-text="formatMoney(form.gross_amount)"></div>
                        </div>
                        <div>
                            <div class="text-[11px] text-slate-500">SRB Withheld</div>
                            <div class="font-semibold text-amber-600 dark:text-amber-400 tabular-nums" x-text="formatMoney(calc.srb_amount)"></div>
                        </div>
                        <div>
                            <div class="text-[11px] text-slate-500">Income Tax WHT</div>
                            <div class="font-semibold text-amber-600 dark:text-amber-400 tabular-nums" x-text="formatMoney(calc.wht_amount)"></div>
                        </div>
                        <div>
                            <div class="text-[11px] text-slate-500">Net Cheque Received</div>
                            <div class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums" x-text="formatMoney(calc.net_cheque)"></div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">Narration (Leave blank for auto-summary)</label>
                        <textarea name="narration" x-model="form.narration" rows="2" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300">Cancel</button>
                        <button type="submit" :disabled="calc.net_cheque < 0 || !form.gross_amount" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-accent-500 hover:bg-accent-600 disabled:opacity-50 text-white text-xs font-medium">
                            <i class="ri-save-line"></i>
                            <span>Post Settlement CV</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const partiesMap = @json($parties->keyBy('id'));
            const partySummaryUrl = @json(route('settlements.party-summary'));
            const today = @json(now()->toDateString());

            const register = () => {
                Alpine.data('settlementsPage', () => ({
                    modalOpen: false,
                    partySummary: null,
                    form: {
                        party_account_id: '',
                        bank_account_id: '',
                        voucher_date: today,
                        cheque_no: '',
                        gross_amount: 0,
                        srb_mode: 'inclusive',
                        srb_rate: 15,
                        srb_withheld_pct: 20,
                        wht_rate: 7,
                        narration: '',
                    },
                    get calc() {
                        const gross = Math.max(0, Number(this.form.gross_amount || 0));
                        const srbRate = Math.max(0, Number(this.form.srb_rate || 0));
                        const srbWithheldPct = Math.max(0, Number(this.form.srb_withheld_pct || 0));
                        const whtRate = Math.max(0, Number(this.form.wht_rate || 0));

                        let fullSrb = 0;
                        if (srbRate > 0 && gross > 0) {
                            if (this.form.srb_mode === 'inclusive') {
                                const base = gross / (1 + (srbRate / 100));
                                fullSrb = gross - base;
                            } else {
                                fullSrb = gross * (srbRate / 100);
                            }
                        }

                        const srbAmount = Math.round(fullSrb * (srbWithheldPct / 100) * 100) / 100;
                        const whtAmount = Math.round(gross * (whtRate / 100) * 100) / 100;
                        const netCheque = Math.round((gross - srbAmount - whtAmount) * 100) / 100;

                        return {
                            srb_amount: srbAmount,
                            wht_amount: whtAmount,
                            net_cheque: netCheque,
                        };
                    },
                    formatMoney(val) {
                        return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    },
                    openCreate() {
                        this.partySummary = null;
                        this.form = {
                            party_account_id: '',
                            bank_account_id: '',
                            voucher_date: today,
                            cheque_no: '',
                            gross_amount: 0,
                            srb_mode: 'inclusive',
                            srb_rate: 15,
                            srb_withheld_pct: 20,
                            wht_rate: 7,
                            narration: '',
                        };
                        this.modalOpen = true;
                    },
                    async onPartyChange() {
                        const p = partiesMap[this.form.party_account_id];
                        if (p) {
                            this.form.srb_rate = p.is_srb_party ? Number(p.srb_percentage || 15) : 0;
                            this.form.wht_rate = Number(p.wht_percentage || 7);
                        }
                        if (!this.form.party_account_id) {
                            this.partySummary = null;
                            return;
                        }
                        try {
                            const res = await fetch(`${partySummaryUrl}?party_id=${this.form.party_account_id}`, {
                                headers: { 'Accept': 'application/json' },
                            });
                            const json = await res.json();
                            this.partySummary = json.data || null;
                        } catch (e) {
                            this.partySummary = null;
                        }
                    },
                }));
            };

            if (window.Alpine) {
                register();
            } else {
                document.addEventListener('alpine:init', register);
            }
        })();
    </script>
@endpush
