package com.zillzill.clothes.data

import android.content.Context
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map

private val Context.zillzillDataStore by preferencesDataStore(name = "zillzill_prefs")

class LocalStore(private val context: Context) {
    private val gson = Gson()
    private val keyToken = stringPreferencesKey("auth_token")
    private val keyCart = stringPreferencesKey("cart_items_json")

    suspend fun getToken(): String? =
        context.zillzillDataStore.data.map { it[keyToken] }.first()

    suspend fun saveToken(token: String?) {
        context.zillzillDataStore.edit { prefs ->
            if (token.isNullOrBlank()) prefs.remove(keyToken) else prefs[keyToken] = token
        }
    }

    suspend fun getCart(): List<CartItem> {
        val raw = context.zillzillDataStore.data.map { it[keyCart] }.first()
        if (raw.isNullOrBlank()) return emptyList()
        return runCatching {
            val type = object : TypeToken<List<CartItem>>() {}.type
            gson.fromJson<List<CartItem>>(raw, type) ?: emptyList()
        }.getOrDefault(emptyList())
    }

    suspend fun saveCart(items: List<CartItem>) {
        context.zillzillDataStore.edit { prefs ->
            prefs[keyCart] = gson.toJson(items)
        }
    }
}
