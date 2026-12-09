<div>
    <!-- Very little is needed to make a happy life. - Marcus Aurelius -->
</div>

<!-- Footer -->
<footer class="footer footer-center p-4 bg-base-100/50 backdrop-blur text-base-content border-t border-base-300/50 mt-auto">
    <aside class="flex items-center gap-4">
        <p class="text-sm opacity-70">
            Copyright © {{ date('Y') }} - {{ config('app.name', 'LogXense Enterprise') }} | Data Logging & Monitoring for Manufacturing Excellence
        </p>
        <div class="flex gap-2 items-center">
            <span class="badge badge-sm badge-ghost">v1.0.0</span>
            <span class="text-xs opacity-50">|</span>
            <a href="{{ route('documentation') }}" class="link link-hover text-xs opacity-70">Documentation</a>
            <span class="text-xs opacity-50">|</span>
            <a href="{{ route('support') }}" class="link link-hover text-xs opacity-70">Support</a>
        </div>
    </aside>
</footer>
