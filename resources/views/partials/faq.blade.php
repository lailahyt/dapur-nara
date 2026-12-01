{{-- F8 FAQ: dari config('katering.faq'). Memakai <details> bawaan browser: bisa dibuka tanpa JavaScript,
     dan atribut name membuat hanya satu jawaban terbuka sekaligus di browser yang mendukung. --}}
<section class="bagian bagian-selang" id="faq">
    <div class="container">

        <div class="judul-bagian reveal">
            <h2>Pertanyaan yang Sering Muncul</h2>
        </div>

        <div class="row justify-content-center">
            <div class="col-lg-9 col-xl-8">
                <div class="faq">
                    @foreach (config('katering.faq') as $item)
                        <div class="reveal">
                            <details class="faq-item" name="faq">
                                <summary>{{ $item['tanya'] }}</summary>
                                <p>{{ $item['jawab'] }}</p>
                            </details>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

    </div>
</section>
