<!doctype html>
<html>
<head>
   @include('includes.head')
   @includeIf('includes.mysite')   
   <script>
      var slider_images = '' <?php //echo json_encode( !empty($slider_images) ? $slider_images->toArray() : []) ?>;
   </script>

</head>
<body>

   <div id="appall" v-cloak>

      @include('includes.header')

      <main role="main" class="pt-5 mb-5">
      @yield('content')

      @php
         $title1 = null;
         $title2 = null;
         $title3 = null;
         $box1 = null;
         $box2 = null;
         $box3 = null;
         if( config('cmsrs.demo') ){
            $title1 = $pageService->getPageDataByShortTitleCache( 'main_page_box1', 'title', $lang );
            $title2 = $pageService->getPageDataByShortTitleCache( 'main_page_box2', 'title', $lang );
            $title3 = $pageService->getPageDataByShortTitleCache( 'main_page_box3', 'title', $lang ); 
            $box1 = $pageService->getPageDataByShortTitleCache( 'main_page_box1', 'content', $lang );
            $box2 = $pageService->getPageDataByShortTitleCache( 'main_page_box2', 'content', $lang );
            $box3 = $pageService->getPageDataByShortTitleCache( 'main_page_box3', 'content', $lang );
         }
      @endphp
      @if( false && $box1 && $box2 && $box3 )
      <div class="mt-5 container">
         <div class='row'>
              <div class='col-md-4'>
               <h3>
                  @if( $title1 )
                     {{ $title1 }}
                  @endif
               </h3>
                <p>
                  @if( $box1 )
                  {{  $box1 }}
                  @endif
                </p>
              </div>
              <div class='col-md-4'>
               <h3>
                  @if( $title2 )
                     {{ $title2 }}
                  @endif
               </h3>
                <p>
                  @if( $box2 )
                  {{  $box2 }}
                  @endif
                </p>
              </div>
              <div class='col-md-4'>
               <h3>
                  @if( $title3 )
                     {{ $title3 }}
                  @endif
               </h3>
                <p>
                  @if( $box3 )
                     {{  $box3 }}
                  @endif
                </p>
              </div>
         </div>
      </div>    
      @endif

      </main><!-- /.container -->
   </div>
   <style>
      [v-cloak] {
         display: none !important;
      }
   </style>   

@if( false &&  !empty($slider_images) )
   <script type="application/javascript" src="/js/slider.js"></script>  
@endif
<script type="application/javascript" src="/js/lib/vue.global.min.js"></script>
<script type="application/javascript" src="/js/lib/axios.min.js"></script>
<script type="application/javascript" src="/js/cmsrs.js"></script>  


@include('includes.footer')
@includeIf('includes.mysitefooter')
</body>
</html>
