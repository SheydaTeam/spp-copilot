# Sheyda PHP Protector --- AI Coding Agent Phase Prompts

این مجموعه شامل پرامپت‌های اجرایی مرحله‌به‌مرحله برای توسعه Sheyda PHP
Protector (SPP) است.

## شرایط ثابت پروژه

-   PHP مشتری: نسخه‌های 8.0 تا 8.5
-   Runtime: PHP خالص و سازگار با Syntax نسخه 8.0
-   بدون Extension اختصاصی، Binary Loader، Composer یا Shell روی هاست
    مشتری
-   اجرای منطق محافظت‌شده به‌صورت Local
-   فرمت اختصاصی بسته: SPB
-   اجرای بایت‌کد با VM اختصاصی نوشته‌شده با PHP
-   عدم استفاده از `eval()` یا تولید و اجرای PHP Source
-   اعتبارسنجی لایسنس کاملاً خارج از SPP و بر عهده سیستم راست‌چین
-   امضای دیجیتال بسته برای تشخیص دستکاری، مستقل از لایسنس

## ترتیب اجرا

1.  `PHASE-0-ARCHITECTURE-AUDIT.md`
2.  `PHASE-1-COMPILER-FOUNDATION.md`
3.  `PHASE-2-BYTECODE-GENERATOR.md`
4.  `PHASE-3-SPB-PACKAGING.md`
5.  `PHASE-4-VIRTUAL-MACHINE.md`
6.  `PHASE-5-NATIVE-WORDPRESS-BRIDGE.md`
7.  `PHASE-6-BUILD-AND-PRODUCT-INTEGRATION.md`
8.  `PHASE-7-SECURITY-PERFORMANCE-RELEASE.md`

## روش استفاده

-   ابتدا اسناد اصلی پروژه را در `docs/` قرار بده.
-   هر بار فقط پرامپت یک فاز را به AI Coding Agent بده.
-   تا وقتی معیارهای پذیرش فاز فعلی با تست واقعی تأیید نشده‌اند، فاز بعدی
    را شروع نکن.
-   خروجی Agent را بازبینی کن؛ گزارش موفقیت بدون لاگ و نتیجه تست کافی
    نیست.
-   اگر تصمیمی مبهم است، Agent باید ADR پیشنهاد کند و نباید حدس بزند.
-   پس از هر فاز، تغییرات را در Git commit کن.

## اسناد مرجع الزامی

-   `docs/TRD.md`
-   `docs/BYTECODE-SPEC.md`
-   `docs/RUNTIME-SPEC.md`
-   `docs/IMPLEMENTATION-PLAN.md`
-   تمام ADRهای تأییدشده
-   `docs/IMPLEMENTATION-STATUS.md`

## نکته امنیتی

SPP هزینه استخراج و مهندسی معکوس را افزایش می‌دهد، اما روی سروری که مدیر
آن کنترل کامل دارد، جلوگیری مطلق از تحلیل یا Patch شدن Runtime ممکن
نیست. از ادعاهای امنیت مطلق خودداری کن.
