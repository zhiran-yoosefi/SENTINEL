-- KEYS[1] = bucket key
-- ARGV[1] = integer capacity, ARGV[2] = refill tokens/second,
-- ARGV[3] = current unix time (milliseconds), ARGV[4] = integer requested cost
local capacity = tonumber(ARGV[1])
local refill = tonumber(ARGV[2])
local now = tonumber(ARGV[3])
local cost = tonumber(ARGV[4])

local function is_finite(value)
  return value ~= nil and value == value and value ~= math.huge and value ~= -math.huge
end

if not is_finite(capacity) or not is_finite(refill)
  or not is_finite(now) or not is_finite(cost)
  or capacity <= 0 or capacity % 1 ~= 0
  or refill <= 0
  or now < 0
  or cost <= 0 or cost % 1 ~= 0
  or cost > capacity then
  return redis.error_reply('invalid token bucket arguments')
end

local state = redis.call('HMGET', KEYS[1], 'tokens', 'updated_at')
local tokens = tonumber(state[1])
local updated = tonumber(state[2])

if not is_finite(tokens) then
  tokens = capacity
end
if not is_finite(updated) then
  updated = now
end

tokens = math.max(0, math.min(capacity, tokens))
local effective_now = math.max(now, updated)
local elapsed = (effective_now - updated) / 1000
local available = math.min(capacity, tokens + elapsed * refill)

local allowed = 0
local retry_after = 0

if available >= cost then
  available = available - cost
  allowed = 1
else
  retry_after = math.ceil((cost - available) / refill)
end

redis.call('HSET', KEYS[1], 'tokens', available, 'updated_at', effective_now)
redis.call('PEXPIRE', KEYS[1], math.ceil((capacity / refill) * 2000))

return {allowed, math.floor(available), retry_after}
