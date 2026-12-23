#ifdef HAVE_CONFIG_H
#include "config.h"
#endif

#include "php.h"
#include "ext/hash/php_hash.h"
#include "ext/standard/info.h"
#include "blake3.h"
#include "php_blake3.h"

#if PHP_VERSION_ID >= 80600
#define blake3_bin2hex zend_bin2hex
#else
static inline void blake3_bin2hex(char *out, const unsigned char *in, size_t in_len)
{
    php_hash_bin2hex(out, in, in_len);
}
#endif

#define PHP_BLAKE3_NAME "BLAKE3"
#define PHP_BLAKE3_VERSION "2026.12.23.1"

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_INFO_EX(arginfo_blake3, 0, 1, IS_STRING, 0)
    ZEND_ARG_TYPE_INFO(0, str, IS_STRING, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, outputSize, IS_LONG, 0, "32")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, key, IS_STRING, 1, "null")
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, rawOutput, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

ZEND_BEGIN_ARG_WITH_RETURN_TYPE_MASK_EX(arginfo_blake3_file, 0, 1, MAY_BE_STRING | MAY_BE_FALSE)
    ZEND_ARG_TYPE_INFO(0, filename, IS_STRING, 0)
    ZEND_ARG_TYPE_INFO_WITH_DEFAULT_VALUE(0, rawOutput, _IS_BOOL, 0, "false")
ZEND_END_ARG_INFO()

static const zend_function_entry blake3_functions[] = {
    PHP_FE(blake3, arginfo_blake3)
    PHP_FE(blake3_file, arginfo_blake3_file)
    PHP_FE_END
};

static void blake3_hash_init(void *context, HashTable *args)
{
    (void) args;
    blake3_hasher_init((blake3_hasher *) context);
}

static void blake3_hash_update(void *context, const unsigned char *buf, size_t count)
{
    blake3_hasher_update((blake3_hasher *) context, buf, count);
}

static void blake3_hash_final(unsigned char *digest, void *context)
{
    blake3_hasher_finalize((const blake3_hasher *) context, digest, BLAKE3_OUT_LEN);
}

static const php_hash_ops php_blake3_hash_ops = {
    "blake3",
    blake3_hash_init,
    blake3_hash_update,
    blake3_hash_final,
    php_hash_copy,
    NULL,
    NULL,
    NULL,
    BLAKE3_OUT_LEN,
    BLAKE3_BLOCK_LEN,
    sizeof(blake3_hasher),
    1,
#if PHP_VERSION_ID >= 80400
    0,
#endif
};

static const zend_module_dep blake3_deps[] = {
    ZEND_MOD_REQUIRED("hash")
    ZEND_MOD_END
};

PHP_MINIT_FUNCTION(blake3)
{
    (void) type;
    (void) module_number;
    REGISTER_LONG_CONSTANT("BLAKE3_OUT_LEN", BLAKE3_OUT_LEN, CONST_PERSISTENT);
    php_hash_register_algo("blake3", &php_blake3_hash_ops);
    return SUCCESS;
}

zend_module_entry blake3_module_entry = {
    STANDARD_MODULE_HEADER_EX,
    NULL,
    blake3_deps,
    PHP_BLAKE3_NAME,
    blake3_functions,
    PHP_MINIT(blake3),
    NULL,
    NULL,
    NULL,
    NULL,
    PHP_BLAKE3_VERSION,
    STANDARD_MODULE_PROPERTIES
};

#ifdef COMPILE_DL_BLAKE3
ZEND_GET_MODULE(blake3)
#endif

static void blake3_return_hash(zval *return_value, const unsigned char *hash,
                               size_t hash_len, bool raw_output)
{
    if (raw_output) {
        ZVAL_STRINGL(return_value, (const char *) hash, hash_len);
        return;
    }

    zend_string *hex = zend_string_safe_alloc(hash_len, 2, 0, 0);
    blake3_bin2hex(ZSTR_VAL(hex), hash, hash_len);
    ZSTR_VAL(hex)[hash_len * 2] = '\0';
    ZVAL_NEW_STR(return_value, hex);
}

PHP_FUNCTION(blake3)
{
    char *data;
    size_t data_len;
    zend_long output_len = BLAKE3_OUT_LEN;
    char *key = NULL;
    size_t key_len = 0;
    bool raw_output = false;

    ZEND_PARSE_PARAMETERS_START(1, 4)
        Z_PARAM_STRING(data, data_len)
        Z_PARAM_OPTIONAL
        Z_PARAM_LONG(output_len)
        Z_PARAM_STRING_OR_NULL(key, key_len)
        Z_PARAM_BOOL(raw_output)
    ZEND_PARSE_PARAMETERS_END();

    if (output_len < 1) {
        zend_argument_value_error(2, "must be greater than 0");
        RETURN_THROWS();
    }

    if ((size_t) output_len > ZSTR_MAX_LEN / 2) {
        zend_argument_value_error(2, "is too large");
        RETURN_THROWS();
    }

    if (key != NULL && key_len != BLAKE3_KEY_LEN) {
        zend_argument_value_error(3, "must be exactly %d bytes long", BLAKE3_KEY_LEN);
        RETURN_THROWS();
    }

    unsigned char *hash = emalloc((size_t) output_len);
    blake3_hasher hasher;
    if (key != NULL) {
        blake3_hasher_init_keyed(&hasher, (const uint8_t *) key);
    } else {
        blake3_hasher_init(&hasher);
    }
    blake3_hasher_update(&hasher, data, data_len);
    blake3_hasher_finalize(&hasher, hash, (size_t) output_len);

    blake3_return_hash(return_value, hash, (size_t) output_len, raw_output);
    efree(hash);
}

PHP_FUNCTION(blake3_file)
{
    char *filename;
    size_t filename_len;
    bool raw_output = false;

    ZEND_PARSE_PARAMETERS_START(1, 2)
        Z_PARAM_PATH(filename, filename_len)
        Z_PARAM_OPTIONAL
        Z_PARAM_BOOL(raw_output)
    ZEND_PARSE_PARAMETERS_END();

    php_stream *stream = php_stream_open_wrapper(filename, "rb", REPORT_ERRORS, NULL);
    if (!stream) {
        RETURN_FALSE;
    }

    unsigned char *hash = emalloc(BLAKE3_OUT_LEN);
    char buf[8192];
    ssize_t n;
    blake3_hasher hasher;

    blake3_hasher_init(&hasher);
    while ((n = php_stream_read(stream, buf, sizeof(buf))) > 0) {
        blake3_hasher_update(&hasher, (const uint8_t *) buf, (size_t) n);
    }
    php_stream_close(stream);

    if (n < 0) {
        efree(hash);
        RETURN_FALSE;
    }

    blake3_hasher_finalize(&hasher, hash, BLAKE3_OUT_LEN);
    blake3_return_hash(return_value, hash, BLAKE3_OUT_LEN, raw_output);
    efree(hash);
}
