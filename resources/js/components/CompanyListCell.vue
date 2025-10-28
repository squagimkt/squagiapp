&lt;template&gt;
  &lt;div class=&quot;relative&quot;&gt;
    &lt;div v-if=&quot;companies &amp;&amp; companies.length &gt; 0&quot; class=&quot;relative&quot;&gt;
      &lt;div class=&quot;flex items-center cursor-pointer&quot; @click=&quot;isOpen = !isOpen&quot;&gt;
        &lt;span&gt;{{ companies[0].name }}&lt;/span&gt;
        &lt;span v-if=&quot;companies.length &gt; 1&quot; class=&quot;ml-1&quot;&gt;
          &lt;svg xmlns=&quot;http://www.w3.org/2000/svg&quot; class=&quot;h-4 w-4&quot; viewBox=&quot;0 0 20 20&quot; fill=&quot;currentColor&quot;&gt;
            &lt;path fill-rule=&quot;evenodd&quot; d=&quot;M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z&quot; clip-rule=&quot;evenodd&quot; /&gt;
          &lt;/svg&gt;
        &lt;/span&gt;
      &lt;/div&gt;
      &lt;div v-if=&quot;isOpen &amp;&amp; companies.length &gt; 1&quot; 
           class=&quot;absolute z-50 mt-1 w-48 bg-neutral-800 border border-neutral-700 rounded shadow-lg&quot;&gt;
        &lt;div v-for=&quot;company in companies.slice(1)&quot; 
             :key=&quot;company.id&quot;
             class=&quot;px-4 py-2 hover:bg-neutral-700&quot;&gt;
          {{ company.name }}
        &lt;/div&gt;
      &lt;/div&gt;
    &lt;/div&gt;
    &lt;span v-else&gt;-&lt;/span&gt;
  &lt;/div&gt;
&lt;/template&gt;

&lt;script setup lang=&quot;ts&quot;&gt;
import { ref, onMounted, onBeforeUnmount } from 'vue'

const props = defineProps&lt;{
  companies: Array&lt;{ id: number; name: string }&gt;
}&gt;()

const isOpen = ref(false)

// Fecha o dropdown quando clicar fora
const handleClickOutside = (event: MouseEvent) =&gt; {
  const target = event.target as HTMLElement
  if (!target.closest('.relative')) {
    isOpen.value = false
  }
}

onMounted(() =&gt; {
  document.addEventListener('click', handleClickOutside)
})

onBeforeUnmount(() =&gt; {
  document.removeEventListener('click', handleClickOutside)
})
&lt;/script&gt;