# Particle Filter – Caesar Cipher Decoder

A demo application that uses a **particle filter** algorithm to break [Caesar cipher](https://en.wikipedia.org/wiki/Caesar_cipher) encrypted messages by aligning letter frequency graphs.

## How It Works

The algorithm compares the letter frequency distribution of an encrypted message against the known frequency distribution of the English alphabet. A particle filter iteratively weights, resamples, and shifts particles (candidate letter mappings) until they converge on the most likely cipher shift, effectively decoding the message.

### Algorithm Steps

1. **Compute message letter frequencies** – Count letter occurrences in the encrypted text and apply Laplace smoothing (configurable `k`).
2. **Weight particles** – For each measured frequency, calculate particle weights based on the distance to the known English letter frequency (`1 / sqrt(distance)` or `1 / distance`).
3. **Normalize weights** – Normalize so that all weights sum to 1.
4. **Resample** – Sample new particles proportional to their normalized weights. Particles with higher weights are more likely to survive.
5. **Shift particles** – Rotate particle letter assignments with a configurable noise ratio to explore the search space.
6. **Repeat** – Iterate through each letter frequency measurement until the particles converge on a single letter index, revealing the cipher shift.

### Parameters

| Parameter | Description |
|---|---|
| **Secret** | The Caesar cipher encrypted text to decode |
| **Smoothing k** | Laplace smoothing constant for message letter frequency |
| **Smooth original alphabet** | Optionally smooth the reference English frequency distribution |
| **Noise ratio** | Probability of particle shift fail (controls exploration vs. exploitation) |
| **Particles per letter** | Number of particles initialized per letter of the alphabet |
| **Weight calculation** | `1 / sqrt(distance)` (less aggressive) or `1 / distance` (more aggressive) |

### Visualization

The demo includes interactive visualizations powered by Google Charts:

- **Motion Chart** – Animated view of the particle filtering process showing alphabet frequencies, measurement frequencies, particle weights, and particle counts over time.
- **Scatter Chart** – Particle positions across measurements showing which letter indices survive over time.
- **Frequency Charts** – Area charts comparing English alphabet frequency, smoothed message frequency, and the final computed graph alignment.

## Demo

[Particle filter graph alignment demo](http://davidpilny.cz/particle-filter.php)

## Links

- [Reddit discussion (r/aiclass)](http://www.reddit.com/r/aiclass/comments/nlqsb/particle_filter_for_caesarian_cipher_nlp_exercise/)
- [Caesar cipher encoding tool](http://rumkin.com/tools/cipher/caesar.php)
