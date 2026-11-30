@extends('_layouts.app')
@section('css')
    <style>
        .pass-rule-list {
            list-style: none;
            padding-left: 0;
            margin-bottom: 0;
            font-size: 9.5pt;
        }
        .pass-rule-list li {
            margin-bottom: 6px;
            display: flex;
            align-items: flex-start;
            line-height: 1.4;
        }
        .pass-rule-list li i {
            margin-right: 8px;
            margin-top: 2px;
            font-size: 11pt;
        }
        .rule-pending {
            color: #6c757d;
        }
        .rule-valid {
            color: #28a745;
            font-weight: 600;
        }
        .rule-invalid {
            color: #dc3545;
            font-weight: 600;
        }
        .pass-guide-box {
            background-color: #f8f9fa;
            border-left: 4px solid #ffb64d;
            padding: 12px 15px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
        .toggle-pass-btn {
            cursor: pointer;
            background: #f1f3f5;
            border: 1px solid #ccc;
            border-left: 0;
            padding: 0 10px;
            display: flex;
            align-items: center;
        }
    </style>
@endsection
@section('pageName', 'Akun')
@section('body')
    <div class="page-wrapper">
        <!-- Page-header start -->
        <div class="page-header">
            <div class="row align-items-end">
                <div class="col-lg-8">
                    <div class="page-header-title">
                        <div class="d-inline">
                            <h4>Akun</h4>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="page-header-breadcrumb">
                        <ul class="breadcrumb-title">
                            <li class="breadcrumb-item">
                                <a href="#"> <i class="feather icon-home"></i>
                                </a>
                            </li>
                            <li class="breadcrumb-item"><a href="#!">Akun</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <!-- Page-header end -->

        <div class="page-body">
            @if (!empty($forceChangePassword) || session('force_change_password'))
                <div class="alert alert-warning icons-alert m-b-20" style="border-left: 5px solid #fe9365;">
                    <p class="m-b-0">
                        <strong><i class="icofont icofont-lock"></i> Wajib Mengganti Password Default!</strong><br>
                        Demi keamanan akun akademik Anda, seluruh mahasiswa yang baru pertama kali login atau masih menggunakan password default/lemah <strong>wajib mengganti password</strong> sesuai ketentuan keamanan di bawah ini sebelum dapat mengakses menu lainnya.
                    </p>
                </div>
            @endif

            <div class="row">
                <div class="col-xl-5 col-md-12">
                    <div class="card user-card-full">
                        <div class="row m-l-0 m-r-0">
                            <div class="col-sm-5 bg-c-lite-green user-profile">
                                <div class="card-block text-center text-white">
                                    <div class="m-b-25">
                                        <img src="{{ asset($mhs->mhs_foto) }}" class="img-radius" alt="Foto"
                                            style="width: 80%">
                                    </div>
                                    <h6 class="f-w-600">{{ $mhs->mhs_nama }}</h6>
                                    <p>NIM : {{ $mhs->mhs_nim }}</p>
                                    <p><strong>{{ $mhs->mhs_angkatan }}</strong></p>
                                </div>
                            </div>
                            <div class="col-sm-7">
                                <div class="card-block">
                                    <h6 class="m-b-20 p-b-5 b-b-default f-w-600">Information</h6>
                                    <div class="row">
                                        <div class="col-sm-12">
                                            <p class="m-b-10 f-w-600">Jurusan/Prodi</p>
                                            <h6 class="text-muted f-w-400">
                                                <a href="#">
                                                    @if ($mhs->jurusan)
                                                        ({{ $mhs->jurusan->jur_jenjang }}) {{ $mhs->jurusan->jur_nama }}
                                                    @else
                                                        -
                                                    @endif
                                                </a>
                                            </h6>
                                        </div>
                                        <div class="col-sm-12">
                                            <hr>
                                            <p class="m-b-10 f-w-600">Pembimbing Akademik</p>
                                            <h6 class="text-muted f-w-400">
                                                <a href="#">
                                                    @if ($mhs->pembimbing)
                                                        {{ $mhs->pembimbing->ds_nama . ($mhs->pembimbing->ds_gelar ? ', ' . $mhs->pembimbing->ds_gelar : '') }}
                                                    @else
                                                        -
                                                    @endif
                                                </a>
                                            </h6>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-7 col-md-12">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="icofont icofont-ui-settings text-warning"></i> Keamanan & Ganti Password</h5>
                            <hr>
                            <div class="card-header-right">
                                <ul class="list-unstyled card-option">
                                    <li><i class="feather icon-maximize full-card"></i></li>
                                    <li><i class="feather icon-minus minimize-card"></i></li>
                                </ul>
                            </div>
                        </div>
                        <div class="card-block">
                            <div class="pass-guide-box">
                                <h6 class="f-w-600 text-dark m-b-10">
                                    <i class="icofont icofont-shield text-warning"></i> Ketentuan Password Baru:
                                </h6>
                                <ul class="pass-rule-list" id="password-checklist">
                                    <li id="chk-length" class="rule-pending">
                                        <i class="icofont icofont-info-circle"></i>
                                        <span><strong>Minimal 18 karakter</strong> (<span id="char-count">0</span>/18 karakter).</span>
                                    </li>
                                    <li id="chk-combo" class="rule-pending">
                                        <i class="icofont icofont-info-circle"></i>
                                        <span><strong>Kombinasi karakter lengkap:</strong> Gunakan campuran huruf besar (A-Z), huruf kecil (a-z), angka (0-9), dan simbol (seperti <code>@</code>, <code>#</code>, <code>$</code>, atau <code>%</code>).</span>
                                    </li>
                                    <li id="chk-personal" class="rule-pending">
                                        <i class="icofont icofont-info-circle"></i>
                                        <span><strong>Hindari informasi pribadi:</strong> Jangan gunakan NIM, nama sendiri, tanggal lahir, nama anggota keluarga/orang tua, atau nomor telepon.</span>
                                    </li>
                                    <li id="chk-sequence" class="rule-pending">
                                        <i class="icofont icofont-info-circle"></i>
                                        <span><strong>Hindari pola urutan yang mudah ditebak:</strong> Jangan gunakan kombinasi berurutan di keyboard seperti <code>123456</code>, <code>qwerty</code>, atau <code>asdfgh</code>.</span>
                                    </li>
                                    <li id="chk-dictionary" class="rule-pending">
                                        <i class="icofont icofont-info-circle"></i>
                                        <span><strong>Hindari kata umum dari kamus:</strong> Jangan gunakan satu kata utuh tanpa modifikasi, seperti <code>password123</code> atau <code>rahasia</code>.</span>
                                    </li>
                                    <li id="chk-match" class="rule-pending">
                                        <i class="icofont icofont-info-circle"></i>
                                        <span><strong>Konfirmasi password cocok</strong> dengan password baru.</span>
                                    </li>
                                </ul>
                            </div>

                            <form id="form-pass" action="{{ route('student.akun.updatePass') }}" method="POST" autocomplete="off">
                                @csrf
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="pass_l" class="req">Password Lama / Default</label>
                                            <div class="input-group input-group-sm">
                                                <input type="password" class="form-control form-control-sm" name="pass_l"
                                                    id="pass_l" placeholder="Masukkan password saat ini" required>
                                                <span class="toggle-pass-btn" onclick="togglePass('pass_l', this)" title="Lihat/Sembunyikan Password">
                                                    <i class="icofont icofont-eye"></i>
                                                </span>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label for="pass_b" class="req">Password Baru (Minimal 18 Karakter)</label>
                                            <div class="input-group input-group-sm">
                                                <input type="password" class="form-control form-control-sm" name="pass_b"
                                                    id="pass_b" minlength="18" placeholder="Minimal 18 karakter kombinasi huruf besar, kecil, angka & simbol" required>
                                                <span class="toggle-pass-btn" onclick="togglePass('pass_b', this)" title="Lihat/Sembunyikan Password">
                                                    <i class="icofont icofont-eye"></i>
                                                </span>
                                            </div>
                                            <small id="pass-feedback" class="form-text text-danger"></small>
                                        </div>
                                        <div class="form-group">
                                            <label for="pass_b2" class="req">Password Baru (Ulangi)</label>
                                            <div class="input-group input-group-sm">
                                                <input type="password" class="form-control form-control-sm" name="pass_b2"
                                                    id="pass_b2" minlength="18" placeholder="Ketik ulang password baru" required>
                                                <span class="toggle-pass-btn" onclick="togglePass('pass_b2', this)" title="Lihat/Sembunyikan Password">
                                                    <i class="icofont icofont-eye"></i>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-12 text-right">
                                        <hr>
                                        <button type="submit" id="btn-submit-pass" class="btn btn-sm btn-mat btn-warning">
                                            <i class="icofont icofont-ui-unlock"></i> Simpan Password Baru
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script type="text/javascript">
        $('#mn5').addClass('active');

        const personalTokens = @json($personalTokens ?? []);
        const commonWords = @json($commonWords ?? []);
        const keyboardSequences = @json($keyboardSequences ?? []);

        function togglePass(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = $(btn).find('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.removeClass('icofont-eye').addClass('icofont-eye-blocked');
            } else {
                input.type = 'password';
                icon.removeClass('icofont-eye-blocked').addClass('icofont-eye');
            }
        }

        function setRuleState(selector, state) {
            const el = $(selector);
            const icon = el.find('i');
            el.removeClass('rule-pending rule-valid rule-invalid');
            icon.removeClass('icofont-info-circle icofont-check-circled icofont-close-circled');

            if (state === 'valid') {
                el.addClass('rule-valid');
                icon.addClass('icofont-check-circled');
            } else if (state === 'invalid') {
                el.addClass('rule-invalid');
                icon.addClass('icofont-close-circled');
            } else {
                el.addClass('rule-pending');
                icon.addClass('icofont-info-circle');
            }
        }

        function evaluatePassword() {
            const pass = $('#pass_b').val() || '';
            const pass2 = $('#pass_b2').val() || '';
            const lower = pass.toLowerCase();

            $('#char-count').text(pass.length);

            if (pass.length === 0) {
                setRuleState('#chk-length', 'pending');
                setRuleState('#chk-combo', 'pending');
                setRuleState('#chk-personal', 'pending');
                setRuleState('#chk-sequence', 'pending');
                setRuleState('#chk-dictionary', 'pending');
                setRuleState('#chk-match', 'pending');
                $('#pass-feedback').text('');
                return false;
            }

            // 1. Minimal 18 karakter
            const isLengthOk = pass.length >= 18;
            setRuleState('#chk-length', isLengthOk ? 'valid' : 'invalid');

            // 2. Kombinasi lengkap (A-Z, a-z, 0-9, simbol, tanpa spasi)
            const hasUpper = /[A-Z]/.test(pass);
            const hasLower = /[a-z]/.test(pass);
            const hasDigit = /[0-9]/.test(pass);
            const hasSymbol = /[^A-Za-z0-9\s]/.test(pass);
            const hasNoSpace = !/\s/.test(pass);
            const isComboOk = hasUpper && hasLower && hasDigit && hasSymbol && hasNoSpace;
            setRuleState('#chk-combo', isComboOk ? 'valid' : 'invalid');

            // 3. Hindari informasi pribadi
            let personalMatched = [];
            for (const item of personalTokens) {
                if (item.value && lower.indexOf(item.value) !== -1) {
                    if (personalMatched.indexOf(item.label) === -1) {
                        personalMatched.push(item.label);
                    }
                }
            }
            const isPersonalOk = personalMatched.length === 0;
            setRuleState('#chk-personal', isPersonalOk ? 'valid' : 'invalid');

            // 4. Hindari pola urutan keyboard/alfabet/angka & pengulangan 4x
            let matchedSeq = null;
            outerSeq:
            for (const seq of keyboardSequences) {
                for (let i = 0; i <= seq.length - 4; i++) {
                    const sub = seq.substring(i, i + 4);
                    if (lower.indexOf(sub) !== -1) {
                        matchedSeq = sub;
                        break outerSeq;
                    }
                }
            }
            const hasRepeat = /(.)\1{3,}/i.test(pass);
            const isSequenceOk = (matchedSeq === null) && !hasRepeat;
            setRuleState('#chk-sequence', isSequenceOk ? 'valid' : 'invalid');

            // 5. Hindari kata umum kamus
            let matchedDict = [];
            for (const word of commonWords) {
                if (lower.indexOf(word) !== -1) {
                    matchedDict.push(word);
                }
            }
            const isDictOk = matchedDict.length === 0;
            setRuleState('#chk-dictionary', isDictOk ? 'valid' : 'invalid');

            // 6. Konfirmasi cocok
            const isMatchOk = pass2.length > 0 && pass === pass2;
            setRuleState('#chk-match', pass2.length === 0 ? 'pending' : (isMatchOk ? 'valid' : 'invalid'));

            // Ringkasan pesan bantuan spesifik
            let hints = [];
            if (!isPersonalOk) {
                hints.push('Terdeteksi informasi pribadi/terlarang: ' + personalMatched.slice(0, 2).join(', '));
            }
            if (matchedSeq !== null) {
                hints.push('Terdeteksi pola urutan: "' + matchedSeq + '"');
            } else if (hasRepeat) {
                hints.push('Terdeteksi pengulangan karakter 4 kali berturut-turut');
            }
            if (!isDictOk) {
                hints.push('Terdeteksi kata umum kamus: "' + matchedDict.slice(0, 2).join(', ') + '"');
            }
            $('#pass-feedback').text(hints.join(' | '));

            return isLengthOk && isComboOk && isPersonalOk && isSequenceOk && isDictOk && isMatchOk;
        }

        $('#pass_b, #pass_b2').on('input keyup change', evaluatePassword);

        $('#form-pass').on('submit', async function(e) {
            e.preventDefault();
            if (!evaluatePassword()) {
                alertError('Mohon pastikan seluruh ketentuan password baru pada daftar di atas telah terpenuhi (bertanda centang hijau).');
                return;
            }
            let data = $(this).serialize();
            let url = $(this).attr('action');
            let res = await sendAjax(url, data);
            if (res.status) {
                $(this).trigger('reset');
                evaluatePassword();
                alertSuccess(res.msg);
                if (res.redirect) {
                    setTimeout(() => {
                        window.location.href = res.redirect;
                    }, 1500);
                }
            } else {
                alertError(res.msg);
                console.log(res);
            }
        });
    </script>
@endsection
