{{-- School panel shared by the sign-in and registration pages --}}
<aside class="auth-brand">
  <div class="auth-brand-top">Est. 1945</div>

  <div class="auth-brand-main">
    <div class="auth-seal">
      <img src="{{ asset('images/navslogo-web.png') }}" alt="Seal of Northern Antique Vocational School"/>
    </div>
    <div>
      <p class="auth-school">Northern Antique Vocational School</p>
      <div class="auth-rule"></div>
      <p class="auth-portal">Digital Archive &amp; Alumni Communication System</p>
      <p class="auth-lede">{{ $lede }}</p>
      <ul class="auth-points">
        <li><i class="fa fa-book-open"></i> Your batch yearbook, ready to view and download</li>
        <li><i class="fa fa-bullhorn"></i> School announcements and alumni events</li>
        <li><i class="fa fa-comments"></i> A direct line to the alumni office</li>
      </ul>
    </div>
  </div>

  <div class="auth-brand-foot">
    <span>Culasi, Antique &middot; Philippines</span>
    <span>&copy; {{ date('Y') }} Digital Archive &amp; NAVS Alumni Communication System</span>
  </div>
</aside>
