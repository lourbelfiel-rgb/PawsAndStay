<script lang="ts">
  import { Link } from '@inertiajs/svelte';
  import { onMount } from 'svelte';
  import gsap from 'gsap';
  import { ScrollTrigger } from 'gsap/ScrollTrigger';
  import Lenis from 'lenis';
  import { money, type Service } from '../types';

  let { services }: { services: Service[] } = $props();
  let root: HTMLDivElement;
  let current = $state(0);
  const chapters = [
    { id: 'welcome', label: 'Welcome' },
    { id: 'everyday', label: 'Everyday care' },
    { id: 'wellbeing', label: 'Wellbeing' },
    { id: 'safer-home', label: 'A safer home' },
    { id: 'about', label: 'About us' },
    { id: 'service-menu', label: 'Service menu' },
    { id: 'make-time', label: 'Book a visit' },
  ];
  const stories = [
    {
      id: 'everyday',
      label: 'Everyday care',
      title: 'Their favourite day.\nEven when you’re away.',
      image: '/images/chapter-walk.jpg',
      alt: 'A dog enjoying time outdoors',
      tone: 'moss',
      names: ['In-Home Pet Sitting', 'Dog Walking', 'Feeding Visit'],
    },
    {
      id: 'wellbeing',
      label: 'Wellbeing',
      title: 'A little attention.\nA lot of peace of mind.',
      image: '/images/chapter-wellness.jpg',
      alt: 'A dog receiving gentle coat care',
      tone: 'sand',
      names: ['Pet Wellness Check', 'Nail Care'],
    },
    {
      id: 'safer-home',
      label: 'A safer home',
      title: 'Room to roam.\nLess to worry about.',
      image: '/images/chapter-home.jpg',
      alt: 'A bright home with space to relax',
      tone: 'forest',
      names: ['Home Safety Audit', 'Pet-Proof Installation', 'Camera Setup'],
    },
  ];
  const about = [
    {
      key: 'problem',
      label: 'The problem',
      title: ['Work calls.', 'They wait.'],
      text: 'Long days and trips leave pets alone. Boarding means unfamiliar places, and finding someone you trust takes time.',
      image: '/images/cat-visit.jpg',
      alt: 'A cat waiting at home, looking at the camera',
      position: '50% 35%',
    },
    {
      key: 'story',
      label: 'Our story',
      title: ['So we started', 'at home.'],
      text: 'Paws & Stay began in Talibon, Bohol, with walks and feeding visits. Wellness checks, nail care and home safety followed as owners asked.',
      image: '/images/chapter-walk.jpg',
      alt: 'A dog enjoying time outdoors',
      position: '50% 50%',
    },
    {
      key: 'goal',
      label: 'Our goal',
      title: ['Care you can', 'see and trust.'],
      text: 'Every pet cared for in its own home, and every owner told what happened, service by service.',
      image: '/images/puppy-visit.jpg',
      alt: 'A puppy in a yellow hoodie looking back over its shoulder',
      position: '50% 62%',
    },
  ];
  let act = $state(0);
  let navigateTo: (id: string) => void = (id) => {
    const target = document.getElementById(id);
    target?.scrollIntoView({ behavior: 'auto' });
    target?.focus({ preventScroll: true });
  };
  function jump(event: MouseEvent, id: string) {
    event.preventDefault();
    navigateTo(id);
  }

  onMount(() => {
    gsap.registerPlugin(ScrollTrigger);
    const media = gsap.matchMedia();
    let alive = true;
    const sections = Array.from(
      root.querySelectorAll<HTMLElement>('[data-chapter]'),
    );
    // Native scrolling always remains available; pinning is only used where a scene fits.
    const observer = new IntersectionObserver(
      (entries) => {
        for (const entry of entries) {
          if (entry.isIntersecting)
            current = sections.indexOf(entry.target as HTMLElement);
        }
      },
      { rootMargin: '-35% 0px -35% 0px', threshold: 0 },
    );
    sections.forEach((section) => observer.observe(section));
    media.add(
      '(prefers-reduced-motion: no-preference)',
      () => {
        const lenis = new Lenis({
          autoRaf: false,
          lerp: 0.075,
          smoothWheel: true,
          wheelMultiplier: 0.85,
          syncTouch: false,
          anchors: true,
          allowNestedScroll: true,
          virtualScroll: ({ event }) => !event.ctrlKey,
        });
        const tick = (time: number) => lenis.raf(time * 1000);
        lenis.on('scroll', ScrollTrigger.update);
        gsap.ticker.add(tick);
        gsap.ticker.lagSmoothing(0);
        navigateTo = (id) => {
          const target = document.getElementById(id);
          const trigger = ScrollTrigger.getById(`chapter-${id}`);
          if (target)
            lenis.scrollTo(trigger ? trigger.start : target, {
              duration: 1.3,
              onComplete: () => target.focus({ preventScroll: true }),
            });
        };
        const intro = gsap.timeline({
          paused: true,
          defaults: { ease: 'power3.out' },
        });
        intro
          .from(root.querySelectorAll('.opening-title .line span'), {
            yPercent: 110,
            duration: 0.7,
            stagger: 0.06,
            force3D: true,
          })
          .from(
            root.querySelectorAll('.opening-actions'),
            { opacity: 0, y: 12, duration: 0.5, stagger: 0.06, force3D: true },
            0.25,
          );
        // Let Inertia reset scroll and the pinned scenes settle before the reveal.
        let startFrame = requestAnimationFrame(() => {
          startFrame = requestAnimationFrame(() => {
            lenis.scrollTo(window.scrollY, { immediate: true });
            intro.play(0);
          });
        });
        let refreshFrame = 0;
        const refresh = () => {
          if (!alive || refreshFrame) return;
          refreshFrame = requestAnimationFrame(() => {
            refreshFrame = 0;
            if (alive) {
              lenis.resize();
              ScrollTrigger.refresh();
            }
          });
        };
        document.fonts?.ready.then(refresh);
        root
          .querySelectorAll('img')
          .forEach((img) => img.addEventListener('load', refresh));
        window.addEventListener('load', refresh);
        return () => {
          window.removeEventListener('load', refresh);
          root
            .querySelectorAll('img')
            .forEach((img) => img.removeEventListener('load', refresh));
          cancelAnimationFrame(startFrame);
          cancelAnimationFrame(refreshFrame);
          intro.kill();
          gsap.ticker.remove(tick);
          gsap.ticker.lagSmoothing(500, 33);
          lenis.destroy();
        };
      },
      root,
    );
    media.add(
      '(min-width: 900px) and (min-height: 650px) and (prefers-reduced-motion: no-preference)',
      () => {
        const aboutSection = sections.find((item) => item.id === 'about');
        aboutSection?.classList.add('is-pinned');
        sections.forEach((section, index) => {
          if (section.id === 'about') return buildAbout(section, index);
          const hold = Number(section.dataset.hold || 1);
          const image = section.querySelector('.scene-image');
          const line = section.querySelector('.scene-meter span');
          const timeline = gsap.timeline({
            scrollTrigger: {
              id: `chapter-${section.id}`,
              trigger: section,
              start: 'top top',
              end: () => `+=${Math.round(window.innerHeight * hold)}`,
              pin: true,
              pinSpacing: true,
              scrub: 0.75,
              anticipatePin: 1,
              invalidateOnRefresh: true,
              onUpdate: (self) => {
                if (self.isActive) {
                  current = index;
                }
              },
              onEnter: () => {
                current = index;
              },
              onEnterBack: () => {
                current = index;
              },
            },
          });
          if (image)
            timeline.fromTo(
              image,
              { scale: 1.07 },
              { scale: 1, duration: 1, ease: 'none' },
              0,
            );
          if (line)
            timeline.fromTo(
              line,
              { scaleX: 0 },
              { scaleX: 1, duration: 1, ease: 'none' },
              0,
            );
          // The image moves slowly while the composition stays fixed for reading.
          timeline.to({}, { duration: 1 }, 0);
        });
        ScrollTrigger.refresh();
        return () => aboutSection?.classList.remove('is-pinned');
      },
      root,
    );
    function buildAbout(section: HTMLElement, index: number) {
      const acts = Array.from(
        section.querySelectorAll<HTMLElement>('.about-act'),
      );
      const meter = section.querySelector('.scene-meter span');
      const timeline = gsap.timeline({
        scrollTrigger: {
          id: 'chapter-about',
          trigger: section,
          start: 'top top',
          end: () =>
            `+=${Math.round(window.innerHeight * Number(section.dataset.hold || 5))}`,
          pin: true,
          pinSpacing: true,
          scrub: 0.9,
          anticipatePin: 1,
          invalidateOnRefresh: true,
          onUpdate: (self) => {
            act = Math.min(
              acts.length - 1,
              Math.floor(self.progress * acts.length * 0.9999),
            );
            if (self.isActive) current = index;
          },
          onEnter: () => (current = index),
          onEnterBack: () => (current = index),
        },
      });
      acts.forEach((el, i) => {
        const photo = el.querySelector('.about-photo');
        const img = el.querySelector('.about-photo img');
        const lines = el.querySelectorAll('.about-title .line span');
        const body = el.querySelectorAll('.about-reveal');
        const start = i;
        gsap.set(el, { autoAlpha: i === 0 ? 1 : 0 });
        if (i > 0) {
          timeline.fromTo(
            el,
            { autoAlpha: 0 },
            { autoAlpha: 1, duration: 0.18, ease: 'none' },
            start - 0.12,
          );
          timeline.fromTo(
            photo,
            { clipPath: 'inset(12% 8% 12% 8%)' },
            {
              clipPath: 'inset(0% 0% 0% 0%)',
              duration: 0.3,
              ease: 'power2.out',
            },
            start - 0.12,
          );
          timeline.fromTo(
            lines,
            { yPercent: 115 },
            { yPercent: 0, duration: 0.22, stagger: 0.05, ease: 'power3.out' },
            start + 0.05,
          );
          timeline.fromTo(
            body,
            { autoAlpha: 0, y: 24 },
            {
              autoAlpha: 1,
              y: 0,
              duration: 0.2,
              stagger: 0.06,
              ease: 'power2.out',
            },
            start + 0.14,
          );
        } else {
          timeline.from(
            lines,
            {
              yPercent: 115,
              duration: 0.22,
              stagger: 0.05,
              ease: 'power3.out',
            },
            0,
          );
          timeline.from(
            body,
            {
              autoAlpha: 0,
              y: 24,
              duration: 0.2,
              stagger: 0.06,
              ease: 'power2.out',
            },
            0.1,
          );
        }
        timeline.fromTo(
          img,
          { scale: 1.18 },
          { scale: 1.02, duration: 1.1, ease: 'none' },
          Math.max(0, start - 0.12),
        );
        if (i < acts.length - 1) {
          timeline.to(
            [...lines, ...body],
            {
              autoAlpha: 0,
              y: -28,
              duration: 0.14,
              stagger: 0,
              ease: 'power1.in',
            },
            start + 0.82,
          );
          timeline.to(
            el,
            { autoAlpha: 0, duration: 0.18, ease: 'none' },
            start + 0.94,
          );
        }
      });
      if (meter)
        timeline.fromTo(
          meter,
          { scaleX: 0 },
          { scaleX: 1, duration: acts.length, ease: 'none' },
          0,
        );
      timeline.to({}, { duration: acts.length }, 0);
    }
    return () => {
      alive = false;
      observer.disconnect();
      media.revert();
    };
  });
</script>

<svelte:head>
  <title>Paws &amp; Stay — A little care. A happier home.</title>
  <meta
    name="description"
    content="Pet sitting, walks, wellness checks and safer homes in Talibon, Bohol. Explore in-home care from Paws & Stay."
  />
</svelte:head>

<div class="home-story" bind:this={root}>
  <nav class="chapter-nav" aria-label="Homepage chapters">
    {#each chapters as chapter, i}
      <a
        href={`#${chapter.id}`}
        class:active={current === i}
        aria-current={current === i ? 'location' : undefined}
        aria-label={chapter.label}
        onclick={(event) => jump(event, chapter.id)}
      >
        <span class="chapter-tooltip">{chapter.label}</span><span
          class="chapter-dot"
        ></span>
      </a>
    {/each}
  </nav>

  <section
    id="welcome"
    class="scene opening-scene"
    data-chapter
    data-hold="1.15"
    tabindex="-1"
    aria-labelledby="home-title"
  >
    <div class="opening-visual">
      <img
        class="scene-image"
        src="/images/story/hero.jpg"
        alt="A golden retriever holding a flower in a sunny garden"
        fetchpriority="high"
      />
      <div class="opening-shade"></div>
    </div>
    <div class="opening-content">
      <h1
        id="home-title"
        class="opening-title"
        aria-label="A little care. A happier home."
      >
        <span class="line"><span>A little care.</span></span><span class="line"
          ><span>A happier</span></span
        ><span class="line"><span>home.</span></span>
      </h1>

      <div class="opening-actions">
        <Link class="story-button light" href="/services"
          >Book <svg
            class="story-arrow"
            aria-hidden="true"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"><path d="M5 19 19 5M5 5h14v14" /></svg
          ></Link
        ><a
          class="story-text-link"
          href="#everyday"
          onclick={(event) => jump(event, 'everyday')}
          >Services <span aria-hidden="true">↓</span></a
        >
      </div>
    </div>

    <div class="scene-bottom">
      <div class="scene-meter"><span></span></div>
      <a
        href="#everyday"
        aria-label="Explore services"
        onclick={(event) => jump(event, 'everyday')}
      >
        <svg
          aria-hidden="true"
          viewBox="0 0 24 24"
          width="20"
          height="20"
          fill="none"
          stroke="currentColor"
          stroke-width="1.7"><path d="M12 4v16m-6-6 6 6 6-6" /></svg
        ></a
      >
    </div>
  </section>

  {#each stories as story}
    <section
      id={story.id}
      class={`scene service-scene ${story.tone}`}
      data-chapter
      data-hold="1.2"
      tabindex="-1"
      aria-labelledby={`${story.id}-title`}
    >
      <div class="service-story-copy">
        <h2 id={`${story.id}-title`}>{story.title}</h2>

        <div class="chapter-services">
          {#each story.names as name}
            {@const service = services.find((item) => item.name === name)}
            {#if service}<Link
                href={`/services/${service.id}`}
                class="chapter-service"
                ><span>{service.name}</span><span class="chapter-price"
                  >{money(service.price)}
                  <svg
                    class="story-arrow"
                    aria-hidden="true"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"><path d="M5 19 19 5M5 5h14v14" /></svg
                  ></span
                ></Link
              >{/if}
          {/each}
        </div>
      </div>
      <div class="service-story-visual">
        <img
          class="scene-image"
          src={story.image}
          alt={story.alt}
          loading="lazy"
        />
      </div>
      <div class="scene-bottom">
        <div class="scene-meter"><span></span></div>
      </div>
    </section>
  {/each}

  <section
    id="about"
    class="scene about-scene"
    data-chapter
    data-hold="5"
    tabindex="-1"
    aria-labelledby="about-title"
  >
    <h2 id="about-title" class="sr-only">About Paws &amp; Stay</h2>
    {#each about as item, i (item.key)}
      <article class="about-act" aria-label={item.label}>
        <div class="about-photo">
          <img
            src={item.image}
            alt={item.alt}
            loading="lazy"
            style:object-position={item.position}
          />
        </div>
        <div class="about-shade"></div>
        <div class="about-text">
          <p class="about-title" role="heading" aria-level="3">
            {#each item.title as line}<span class="line"
                ><span>{line}</span></span
              >{/each}
          </p>
          <p class="about-body about-reveal">{item.text}</p>
          {#if i === about.length - 1}
            <div class="about-reveal">
              <Link class="story-button light" href="/services"
                >Book <svg
                  class="story-arrow"
                  aria-hidden="true"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="1.7"><path d="M5 19 19 5M5 5h14v14" /></svg
                ></Link
              >
            </div>
          {/if}
        </div>
      </article>
    {/each}
    <ol class="about-index" aria-label="About us chapters">
      {#each about as item, i (item.key)}<li class:active={act === i}>
          {item.label}
        </li>{/each}
    </ol>
    <div class="scene-bottom">
      <div class="scene-meter"><span></span></div>
    </div>
  </section>

  <section
    id="service-menu"
    class="scene menu-scene"
    data-chapter
    data-hold="0.9"
    tabindex="-1"
    aria-labelledby="menu-title"
  >
    <div class="menu-heading">
      <div>
        <h2 id="menu-title">Services.</h2>
      </div>
      <Link class="story-text-link" href="/services"
        >View all <svg
          class="story-arrow"
          aria-hidden="true"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="1.7"><path d="M5 19 19 5M5 5h14v14" /></svg
        ></Link
      >
    </div>
    <div class="story-service-grid">
      {#each services.slice(0, 8) as service}
        <Link class="story-service-card" href={`/services/${service.id}`}
          ><div class="menu-image">
            <img src={service.art} alt="" loading="lazy" />
          </div>
          <div class="menu-card-copy">
            <h3>{service.name}</h3>
            <span
              >{money(service.price)}
              <svg
                class="story-arrow"
                aria-hidden="true"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"><path d="M5 19 19 5M5 5h14v14" /></svg
              ></span
            >
          </div></Link
        >
      {/each}
    </div>
    <div class="scene-bottom">
      <div class="scene-meter"><span></span></div>
    </div>
  </section>

  <section
    id="make-time"
    class="scene closing-scene"
    data-chapter
    data-hold="0.6"
    tabindex="-1"
    aria-labelledby="closing-title"
  >
    <img
      class="scene-image"
      src="/images/story/companion.jpg"
      alt="A happy dog resting outdoors in the grass"
      loading="lazy"
    />
    <div class="closing-shade"></div>
    <div class="closing-copy">
      <h2 id="closing-title">Book a visit.</h2>

      <Link class="story-button light" href="/services"
        >Book <svg
          class="story-arrow"
          aria-hidden="true"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="1.7"><path d="M5 19 19 5M5 5h14v14" /></svg
        ></Link
      >
    </div>
    <div class="scene-bottom">
      <div class="scene-meter"><span></span></div>
    </div>
  </section>
</div>
