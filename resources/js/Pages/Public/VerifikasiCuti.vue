<script setup>
import { Head } from '@inertiajs/vue3'

defineProps({ data: Object })
</script>

<template>
  <Head title="Verifikasi Persetujuan Cuti" />

  <main class="min-h-screen bg-black p-4 text-white">
    <div class="mx-auto max-w-md rounded-2xl border border-gray-800 p-5">
      <h1 class="mb-4 text-lg font-bold">VERIFIKASI PERSETUJUAN CUTI</h1>

      <template v-if="data">
        <div class="mb-4 rounded-xl bg-neutral-800 p-4">
          <p class="text-2xl text-green-500">✓ <span class="text-sm">TERVERIFIKASI</span></p>
          <p class="mt-2 font-bold">DOKUMEN TELAH DISETUJUI SECARA ELEKTRONIK</p>
          <p class="mt-1 text-sm text-gray-400">
            Dokumen ini diterbitkan melalui Sistem Informasi Cuti ASN (SICA).
          </p>
        </div>

        <dl class="divide-y divide-gray-800 text-sm">
          <div
            v-for="[label, nilai] in [
              ['Pejabat pemberi persetujuan', data.pejabat],
              ['Status persetujuan', 'Disetujui'],
              ['Nama pegawai', data.nama],
              ['NIP', data.nip],
              ['Tanggal persetujuan', data.tanggal],
            ]"
            :key="label"
            class="grid grid-cols-2 gap-3 py-3"
          >
            <dt class="text-gray-400">{{ label }}</dt>
            <dd class="break-words">{{ nilai }}</dd>
          </div>
        </dl>

        <p class="mt-2 border-t border-gray-800 pt-4 text-xs text-gray-400">
          Persetujuan telah dilakukan secara elektronik oleh pejabat berwenang melalui sistem.
          Dokumen ini sah sebagai bukti administrasi persetujuan sesuai dengan ketentuan yang berlaku.
        </p>
      </template>

      <p v-else class="rounded-xl bg-red-950 p-4 text-red-300">
        Data persetujuan tidak ditemukan atau sudah tidak berlaku.
      </p>
    </div>
  </main>
</template>