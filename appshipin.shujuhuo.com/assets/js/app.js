document.addEventListener('DOMContentLoaded', () => {
    let lastTouchEnd = 0;
    let lastTouchStart = 0;
    let plusReady = typeof window.plus !== 'undefined';
    const isInteractiveTarget = target => !!target?.closest('input, textarea, select, button, a, label, summary, details, [role="button"]');
    document.addEventListener('plusready', () => {
        plusReady = true;
    });
    ['gesturestart', 'gesturechange', 'gestureend'].forEach(eventName => {
        document.addEventListener(eventName, event => event.preventDefault(), { passive: false });
    });
    document.addEventListener('touchstart', event => {
        if (event.touches.length > 1) {
            event.preventDefault();
            return;
        }
        const now = Date.now();
        if (now - lastTouchStart <= 350 && !isInteractiveTarget(event.target)) {
            event.preventDefault();
        }
        lastTouchStart = now;
    }, { passive: false });
    document.addEventListener('touchend', event => {
        const now = Date.now();
        if (now - lastTouchEnd <= 350 && !isInteractiveTarget(event.target)) {
            event.preventDefault();
        }
        lastTouchEnd = now;
    }, { passive: false });
    document.addEventListener('dblclick', event => event.preventDefault(), { passive: false });

    const mask = document.getElementById('vipMask');
    document.querySelectorAll('[data-login-required]').forEach(link => link.addEventListener('click', event => {
        event.preventDefault();
        if (confirm('请先登录后再开通会员观看，是否前往登录？')) {
            window.location.href = link.dataset.loginRequired || 'login.php';
        }
    }));
    const vipPayForm = document.getElementById('vipPayForm');
    const selectedPackageId = document.getElementById('selectedPackageId');
    const vipAgreementNotice = document.getElementById('vipAgreementNotice');
    const vipAgreementCheckbox = document.getElementById('vipAgreementCheckbox');
    const vipAgreementMask = document.getElementById('vipAgreementMask');
    const vipAgreementOpen = document.querySelector('[data-open-vip-agreement]');
    let selected = document.querySelector('.package-card')?.dataset.id || selectedPackageId?.value || '';
    let submittingPayment = false;
    const isIosStandalone = /iP(hone|ad|od)/i.test(navigator.userAgent) && (navigator.standalone === true || window.matchMedia('(display-mode: standalone)').matches);
    const hasPlusRuntime = () => plusReady && typeof window.plus !== 'undefined' && !!window.plus?.runtime?.openURL;

    const setVipAgreementNotice = visible => {
        vipAgreementNotice?.classList.toggle('is-hidden', !visible);
    };

    const closeVipAgreementPage = () => {
        vipAgreementMask?.classList.remove('show');
        vipAgreementMask?.setAttribute('aria-hidden', 'true');
    };

    const openVipAgreementPage = () => {
        mask?.classList.add('show');
        vipAgreementMask?.classList.add('show');
        vipAgreementMask?.setAttribute('aria-hidden', 'false');
    };

    const openVipSheet = () => {
        closeVipAgreementPage();
        mask?.classList.add('show');
        if (vipAgreementCheckbox) {
            vipAgreementCheckbox.checked = false;
        }
        setVipAgreementNotice(true);
    };

    document.querySelectorAll('[data-open-vip]').forEach(btn => btn.addEventListener('click', event => {
        event.preventDefault();
        openVipSheet();
    }));

    vipAgreementOpen?.addEventListener('click', event => {
        event.preventDefault();
        event.stopPropagation();
        openVipAgreementPage();
    });

    document.querySelectorAll('[data-close-vip-agreement]').forEach(btn => btn.addEventListener('click', event => {
        event.preventDefault();
        event.stopPropagation();
        closeVipAgreementPage();
    }));

    document.querySelectorAll('[data-close-vip]').forEach(btn => btn.addEventListener('click', () => {
        closeVipAgreementPage();
        mask?.classList.remove('show');
    }));

    mask?.addEventListener('click', event => {
        if (event.target === mask) {
            closeVipAgreementPage();
            mask.classList.remove('show');
        }
    });

    vipAgreementCheckbox?.addEventListener('change', () => {
        const accepted = !!vipAgreementCheckbox.checked;
        setVipAgreementNotice(!accepted);
    });

    const keepVipSheetVisible = () => {
        mask?.classList.add('show');
        setVipAgreementNotice(true);
    };

    const ensureVipAgreementAccepted = () => {
        if (!vipAgreementCheckbox?.checked) {
            keepVipSheetVisible();
            setTimeout(keepVipSheetVisible, 0);
            vipAgreementCheckbox?.focus();
            return false;
        }
        return true;
    };

    const openExternalPaymentUrl = payUrl => {
        if (!payUrl) return false;
        if (hasPlusRuntime()) {
            window.plus.runtime.openURL(payUrl);
            return true;
        }
        window.location.href = payUrl;
        return true;
    };

    const syncVideoPlayerLayout = player => {
        const stage = player.closest('.video-stage');
        if (!stage || !player.videoWidth || !player.videoHeight) {
            return;
        }
        const portrait = player.videoHeight > player.videoWidth;
        player.classList.toggle('is-portrait', portrait);
        player.classList.toggle('is-landscape', !portrait);
        stage.classList.toggle('is-portrait', portrait);
        stage.classList.toggle('is-landscape', !portrait);
    };

    document.querySelectorAll('.real-player').forEach(player => {
        const applyLayout = () => syncVideoPlayerLayout(player);
        if (player.readyState >= 1) {
            applyLayout();
        }
        player.addEventListener('loadedmetadata', applyLayout);
    });

    const selectPackage = card => {
        document.querySelectorAll('.package-card').forEach(item => item.classList.remove('selected'));
        card.classList.add('selected');
        selected = card.dataset.id;
        if (selectedPackageId) {
            selectedPackageId.value = selected;
        }
    };

    const submitVipPaymentNative = () => {
        if (submittingPayment) return;
        if (!selected) {
            alert('请选择会员套餐');
            return;
        }
        if (!ensureVipAgreementAccepted()) {
            return;
        }
        submittingPayment = true;
        if (selectedPackageId) {
            selectedPackageId.value = selected;
        }
        if (vipPayForm) {
            HTMLFormElement.prototype.submit.call(vipPayForm);
        }
    };

    const submitVipPayment = async () => {
        if (isIosStandalone) {
            submitVipPaymentNative();
            return;
        }
        if (submittingPayment) return;
        if (!selected) {
            alert('请选择会员套餐');
            return;
        }
        if (!ensureVipAgreementAccepted()) {
            return;
        }
        submittingPayment = true;
        try {
            const formData = vipPayForm ? new FormData(vipPayForm) : new FormData();
            formData.set('package_id', selected);
            const response = await fetch(vipPayForm?.action || 'api/buy_vip.php', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            const data = await response.json();
            if (!data.ok || !data.pay_url) {
                throw new Error(data.message || '支付跳转失败，请稍后重试');
            }
            openExternalPaymentUrl(data.pay_url);
        } catch (error) {
            alert(error.message || '支付跳转失败，请检查支付配置');
            submittingPayment = false;
        }
    };

    document.querySelectorAll('.package-card').forEach(card => {
        card.addEventListener('click', event => {
            event.preventDefault();
            event.stopPropagation();
            selectPackage(card);
            if (isIosStandalone) {
                submitVipPaymentNative();
            } else {
                submitVipPayment();
            }
        });
        card.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                event.stopPropagation();
                selectPackage(card);
                if (isIosStandalone) {
                    submitVipPaymentNative();
                } else {
                    submitVipPayment();
                }
            }
        });
    });

    vipPayForm?.addEventListener('submit', async event => {
        event.preventDefault();
        if (isIosStandalone) {
            submitVipPaymentNative();
            return;
        }
        submitVipPayment();
    });
});

document.querySelectorAll('[data-copy]').forEach(btn => {
    btn.addEventListener('click', async () => {
        const text = btn.dataset.copy || '';
        if (!text) return;
        try {
            await navigator.clipboard.writeText(text);
            alert('已复制：' + text);
        } catch (e) {
            try {
                const textarea = document.createElement('textarea');
                textarea.value = text;
                textarea.setAttribute('readonly', 'readonly');
                textarea.style.position = 'fixed';
                textarea.style.opacity = '0';
                textarea.style.left = '-9999px';
                document.body.appendChild(textarea);
                textarea.select();
                textarea.setSelectionRange(0, textarea.value.length);
                const copied = document.execCommand('copy');
                document.body.removeChild(textarea);
                if (copied) {
                    alert('已复制：' + text);
                    return;
                }
            } catch (copyError) {
            }
            window.prompt('请手动复制', text);
        }
    });
});
