<div id="page_id" data-page-id="{{ !empty($page) ? $page->id : ''}}"></div>  
<div id="lang" data-lang="{{$lang ?  $lang : ''}}"></div>    
<div id="is_shop" data-is-shop="{{ config('cmsrs.features.shop') }}"></div>          
<div id="is_demo" data-is-demo="{{ config('cmsrs.demo') }}"></div>          
<div id="commented" data-commented="{{ !empty($page) ? $page->commented : '' }}"></div>          
<div id="currency" data-currency="{{ $currency }}"></div>          

@php
  $adminUrl = config('cmsrs.demo') ? '/admin-demo' : '/admin/'; 
  $urlLang = $defaultLang == $lang ? '/'.$lang : '';
@endphp

@if (config('cmsrs.demo'))
  <div class="container alert alert-danger small py-1 mb-0 text-center" role="alert">
    <div>{{ __('This demo version was created solely for demonstration purposes.') }}</div>
    <div>{{ __('All products in the store are test products, and the store does not sell real products.') }}</div>
  </div>
@endif

@if (config('cmsrs.features.shop') && $urlShop)
  <div class="container d-flex flex-column flex-md-row align-items-md-center gap-2 py-2">
    <form method="GET" action="{{ $urlShop }}" class="d-flex align-items-center gap-2 mb-0">
      <input type="search" name="search" value="{{ is_string(request()->query('search')) ? request()->query('search') : '' }}" class="form-control form-control-sm rounded flex-grow-1" style="max-width: 18rem;" placeholder="{{ __('Search products') }}" aria-label="{{ __('Search') }}" />
      <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Search') }}</button>
    </form>
    <div class="small ms-md-auto text-md-end">
      <div>{{ __('Admin panel') }}: <a href="{{ $adminUrl }}" class="fw-semibold">{{ $adminUrl }}</a></div>
      <div>{{ __('More Information') }}: <a title="cmsRS" href="https://www.cmsrs.pl{{ $urlLang }}">www.cmsrs.pl</a></div>
    </div>
  </div>
@endif


<nav class="navbar navbar-expand-lg navbar-dark  {{ config('cmsrs.demo') ? 'bg-dark' : 'bg-secondary' }} sticky-top lead">
    <a class="navbar-brand" href="{{ url($urlMainPage) }}">
        @php
            $path = public_path('images/mysite/logo.svg');
            $isExists = file_exists($path);
        @endphp

        @if ($isExists)    
        <img id="logo_cmsrs" src="/images/mysite/logo.svg" alt="{{ config('app.name', 'cmsRS') }}" />
        @else
        <img id="logo_cmsrs" src="/images/cms/logo_cmsrs.svg" alt="{{ config('app.name', 'cmsRS') }}" />
        @endif
    </a>
  <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarsExampleDefault" aria-controls="navbarsExampleDefault" aria-expanded="false" aria-label="Toggle navigation">
    <span class="navbar-toggler-icon"></span>
  </button>
  <div class="collapse navbar-collapse" id="navbarsExampleDefault">
      <ul class="nav-main-rs  navbar-nav me-auto">
          @foreach ($treeMenu as $menu)
            <li class="nav-item dropdown">
            @if ($menu['url'])
              <a class=" ms-3 nav-link" href="{{ $menu['url'][$lang] }}">
                {{ $menu['menu_name'][$lang] }}
              </a>
            @elseif (count($menu['pages']) === 1 && empty($menu['pages'][0]['children']))
              <a class="ms-3 nav-link" href="{{ $menu['pages'][0]['url'][$lang] }}">
                {{ $menu['menu_name'][$lang] }}
              </a>
            @else
              <a class="nav-link dropdown-toggle ms-3" href="#" id="dropdown{{ $menu['id'] }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                {{ $menu['menu_name'][$lang] }}
              </a>
              <div class="dropdown-menu" aria-labelledby="dropdown{{ $menu['id'] }}">
                @foreach ($menu['pages'] as $pageMenu)
                    <a class="dropdown-item" href="{{ $pageMenu['url'][$lang] }}">
                      {{  $pageMenu['short_title'][$lang] }}
                    </a>
                    @if (isSet($pageMenu['children']) && is_array($pageMenu['children']) )
                        @foreach ($pageMenu['children'] as $p)
                            <a class="dropdown-item ms-3" href="{{ $p['url'][$lang]}}">
                                {{ $p['short_title'][$lang] }}
                            </a>
                        @endforeach
                    @endif
                @endforeach
                </div>
            @endif
            </li>
            @endforeach
      </ul>
  </div>
    <ul class="list-unstyled  m-0 p-0">
      @if (config('cmsrs.features.shop'))
        <li class="nav-item ms-1  me-4 cursor-pointer" v-on:click="toglebasket()">
          <i style="font-size:40px;color:#ff5050" class="fa">&#xf07a;</i>
          <span style="color:#ff5050">@{{ cart_length ? cart_length : '' }}</span>
        </li>        
        <div class="p-4 me-3" id="appbasket" style="display: none" >
          <div v-if="cart_length === 0" >{{ __('There are no products in the cart') }}</div>
          <div v-if="cart_length !== 0" >{{ __('SHOPPING CART') }}</div>          
          <ul>
            <li class="mt-2" v-for="item in cart" v-bind:key="item.id">              
              <div>@{{ item.name }}</div>
              <span>@{{ item.price_description }} x @{{ item.qty }}</span>
              <div class="button-group">
                <button class="btn" v-on:click="increment(item)">+</button>
                <button class="btn" v-on:click="decrement(item)">-</button>
              </div>
            </li>
          </ul>
          <div v-if="cart.length">
            <div class="ms-4 cart-total">{{ __('Total') }}: @{{ total_sanit }} </div>
            <button class="ms-4 btn" v-on:click="pay()">{{ __('Pay') }}</button>
          </div>      
        </div>          
    @endif
    </ul>
    <ul class="nav navbar-nav ms-auto" >
      <!-- Authentication Links -->
      @if (config('cmsrs.features.login') && ! config('cmsrs.demo'))
        @php 
            $loginStyle = $manyLangs ? 'me-4' : '';
        @endphp
        @guest            
              @if ( config('cmsrs.features.login') )        
              <li class="nav-item {{$loginStyle}}">
                  <a class="nav-link" href="{{ $manyLangs ? route('login', ['lang' => $lang ]) : route('login') }}">
                    {{ __('Login') }}
                  </a>
              </li>
              @endif              
              @if (Route::has('register') && config('cmsrs.features.register') )
                  <li class="nav-item  {{$loginStyle}}">
                      <a class="nav-link" href="{{ $manyLangs ? route('register', ['lang' => $lang ]) : route('register') }}">
                      {{ __('Register') }}
                      </a>
                  </li>
              @endif
        @else
              <li class="nav-item active {{$loginStyle}}">
                    <a class="nav-link" href="{{ $manyLangs ? route('home', ['lang' => $lang ]) : route('home') }}">
                    {{ __('Home') }}
                    </a>
              </li>
              <form id="logout-form" action="{{ route('logout') }}" method="POST" >
                                        @csrf
                                        <input type="submit" value="{{ __('Log out') }}"  class="nav-link" style="background:none; border-width:0px; cursor: pointer;" />
              </form>
        @endguest
      @endif
      @if ( $manyLangs )
        <li class="d-flex flex-row">
        @foreach ($allUrlsByPageOrRouteName as $ll => $changeLang)
            <div class="ms-2  nav-item">
              <a class="changelang nav-link  {{ ($ll == $lang) ? 'active' : '' }}" href="{{ $changeLang }}">
                <img src="/images/cms/{{ $ll }}.png" alt="{{ $ll }}" /> {{ strtoupper($ll) }}
              </a>
            </div>
          @endforeach
        </li>
       @endif
     </ul>
</nav>
